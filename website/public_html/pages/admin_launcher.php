<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();

$pageTitle = 'DeepWorld Launcher — управление';
$pageDescription = 'Релизы приложения, клиенты серверов и отчёты DeepWorld Launcher.';
$pageRobots = 'noindex,nofollow';
$message = '';
$error = '';

$servers = [];
$appReleases = [];
$modpackReleases = [];
$crashReports = [];
$launcherEvents = [];
$activeTokens = 0;
$publisherConfigured = launcher_publish_token_configured();

function launcher_admin_valid_url(string $url): bool
{
    return preg_match('~^https://~i', $url) === 1 || str_starts_with($url, '/');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf_or_fail();
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'save_app_release') {
            if (!db_table_exists('launcher_app_releases')) throw new RuntimeException('Сначала обновите базу данных.');
            $id = (int) ($_POST['id'] ?? 0);
            $version = trim((string) ($_POST['version'] ?? ''));
            $channel = strtolower(trim((string) ($_POST['channel'] ?? 'stable')));
            $platform = strtolower(trim((string) ($_POST['platform'] ?? 'windows-x64')));
            $title = mb_substr(trim((string) ($_POST['title'] ?? '')), 0, 150);
            $changelog = trim((string) ($_POST['changelog'] ?? ''));
            $url = trim((string) ($_POST['download_url'] ?? ''));
            $sha256 = strtolower(trim((string) ($_POST['sha256'] ?? '')));
            $size = max(0, (int) ($_POST['file_size'] ?? 0));
            $minimum = mb_substr(trim((string) ($_POST['minimum_supported_version'] ?? '')), 0, 50);
            $mandatory = !empty($_POST['is_mandatory']) ? 1 : 0;
            $published = !empty($_POST['is_published']) ? 1 : 0;
            if (!preg_match('/^[0-9A-Za-z._-]{1,50}$/', $version)) throw new RuntimeException('Укажите корректную версию приложения.');
            if (!launcher_channel_is_valid($channel)) throw new RuntimeException('Некорректный канал.');
            if (!launcher_platform_is_valid($platform)) throw new RuntimeException('Некорректная платформа.');
            if (!launcher_admin_valid_url($url)) throw new RuntimeException('Ссылка должна использовать HTTPS или путь от корня сайта.');
            if (!preg_match('/^[a-f0-9]{64}$/', $sha256)) throw new RuntimeException('Укажите SHA-256 установщика.');
            if ($id > 0) {
                db()->prepare(
                    'UPDATE launcher_app_releases SET version=?,channel=?,platform=?,title=?,changelog=?,download_url=?,sha256=?,file_size=?,
                     minimum_supported_version=?,is_mandatory=?,is_published=?,published_at=IF(?=1,COALESCE(published_at,NOW()),NULL) WHERE id=?'
                )->execute([$version,$channel,$platform,$title,$changelog,$url,$sha256,$size,$minimum,$mandatory,$published,$published,$id]);
                $message = 'Релиз приложения обновлён.';
            } else {
                db()->prepare(
                    'INSERT INTO launcher_app_releases(version,channel,platform,title,changelog,download_url,sha256,file_size,
                     minimum_supported_version,is_mandatory,is_published,published_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,IF(?=1,NOW(),NULL))'
                )->execute([$version,$channel,$platform,$title,$changelog,$url,$sha256,$size,$minimum,$mandatory,$published,$published]);
                $message = 'Релиз приложения добавлен.';
            }
        } elseif ($action === 'delete_app_release') {
            db()->prepare('DELETE FROM launcher_app_releases WHERE id=?')->execute([(int) ($_POST['id'] ?? 0)]);
            $message = 'Релиз приложения удалён.';
        } elseif ($action === 'save_modpack_release') {
            if (!db_table_exists('modpack_releases')) throw new RuntimeException('Сначала обновите базу данных.');
            $id = (int) ($_POST['id'] ?? 0);
            $serverId = (int) ($_POST['server_id'] ?? 0);
            $version = trim((string) ($_POST['release_version'] ?? ''));
            $channel = strtolower(trim((string) ($_POST['channel'] ?? 'stable')));
            $status = strtolower(trim((string) ($_POST['status'] ?? 'draft')));
            $minecraft = mb_substr(trim((string) ($_POST['minecraft_version'] ?? '')), 0, 50);
            $loader = mb_substr(trim((string) ($_POST['loader'] ?? '')), 0, 50);
            $loaderVersion = mb_substr(trim((string) ($_POST['loader_version'] ?? '')), 0, 50);
            $javaMajor = max(8, min(30, (int) ($_POST['java_major'] ?? 21)));
            $ramMin = max(2, min(64, (int) ($_POST['ram_min'] ?? 4)));
            $ramRecommended = max($ramMin, min(64, (int) ($_POST['ram_recommended'] ?? 8)));
            $changelog = trim((string) ($_POST['changelog'] ?? ''));
            $mandatory = !empty($_POST['is_mandatory']) ? 1 : 0;
            if ($serverId < 1) throw new RuntimeException('Выберите сервер.');
            if (!preg_match('/^[0-9A-Za-z._-]{1,50}$/', $version)) throw new RuntimeException('Некорректная версия модпака.');
            if (!launcher_channel_is_valid($channel)) throw new RuntimeException('Некорректный канал модпака.');
            if (!in_array($status, ['draft','published','archived'], true)) throw new RuntimeException('Некорректный статус.');
            $serverStmt = db()->prepare('SELECT id,slug,name FROM servers WHERE id=? LIMIT 1');
            $serverStmt->execute([$serverId]);
            $server = $serverStmt->fetch(PDO::FETCH_ASSOC);
            if (!$server || empty($server['slug'])) throw new RuntimeException('Сервер не найден или не имеет slug.');

            $manifestInfo = null;
            $existing = null;
            if ($id > 0) {
                $existingStmt = db()->prepare('SELECT * FROM modpack_releases WHERE id=?');
                $existingStmt->execute([$id]);
                $existing = $existingStmt->fetch(PDO::FETCH_ASSOC) ?: null;
                if (!$existing) throw new RuntimeException('Релиз модпака не найден.');
            }
            $upload = $_FILES['manifest'] ?? null;
            if (is_array($upload) && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                if ((int) $upload['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Не удалось загрузить manifest.json.');
                if ((int) ($upload['size'] ?? 0) > 25 * 1024 * 1024) throw new RuntimeException('Манифест превышает 25 МБ.');
                $raw = file_get_contents((string) $upload['tmp_name']);
                if (!is_string($raw)) throw new RuntimeException('Не удалось прочитать манифест.');
                $decoded = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
                if (!is_array($decoded)) throw new RuntimeException('Некорректный JSON-манифест.');
                $decoded['slug'] = (string) $server['slug'];
                $decoded['version'] = $version;
                $decoded['channel'] = $channel;
                $manifestInfo = launcher_store_manifest($decoded);
            } elseif (!$existing) {
                throw new RuntimeException('Для нового релиза загрузите manifest.json.');
            }

            $manifestPath = $manifestInfo['path'] ?? (string) $existing['manifest_path'];
            $manifestHash = $manifestInfo['sha256'] ?? (string) $existing['manifest_sha256'];
            $totalFiles = $manifestInfo['total_files'] ?? (int) $existing['total_files'];
            $totalSize = $manifestInfo['total_size'] ?? (int) $existing['total_size'];
            if ($id > 0) {
                db()->prepare(
                    'UPDATE modpack_releases SET server_id=?,release_version=?,channel=?,status=?,minecraft_version=?,loader=?,loader_version=?,
                     java_major=?,ram_min=?,ram_recommended=?,manifest_path=?,manifest_sha256=?,total_files=?,total_size=?,changelog=?,is_mandatory=?,
                     published_at=IF(?=\'published\',COALESCE(published_at,NOW()),published_at) WHERE id=?'
                )->execute([$serverId,$version,$channel,$status,$minecraft,$loader,$loaderVersion,$javaMajor,$ramMin,$ramRecommended,
                    $manifestPath,$manifestHash,$totalFiles,$totalSize,$changelog,$mandatory,$status,$id]);
                $message = 'Релиз модпака обновлён.';
            } else {
                db()->prepare(
                    'INSERT INTO modpack_releases(server_id,release_version,channel,status,minecraft_version,loader,loader_version,java_major,
                     ram_min,ram_recommended,manifest_path,manifest_sha256,total_files,total_size,changelog,is_mandatory,published_at)
                     VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,IF(?=\'published\',NOW(),NULL))'
                )->execute([$serverId,$version,$channel,$status,$minecraft,$loader,$loaderVersion,$javaMajor,$ramMin,$ramRecommended,
                    $manifestPath,$manifestHash,$totalFiles,$totalSize,$changelog,$mandatory,$status]);
                $message = 'Релиз модпака добавлен.';
            }
            if ($status === 'published') {
                db()->prepare('UPDATE servers SET modpack_version=? WHERE id=?')->execute([$version,$serverId]);
            }
        } elseif ($action === 'delete_modpack_release') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = db()->prepare('SELECT manifest_path FROM modpack_releases WHERE id=?');
            $stmt->execute([$id]);
            $path = (string) ($stmt->fetchColumn() ?: '');
            db()->prepare('DELETE FROM modpack_releases WHERE id=?')->execute([$id]);
            if ($path !== '') {
                $countStmt = db()->prepare('SELECT COUNT(*) FROM modpack_releases WHERE manifest_path=?');
                $countStmt->execute([$path]);
                if ((int) $countStmt->fetchColumn() === 0) {
                    try { $file = launcher_manifest_file_path($path); if (is_file($file)) @unlink($file); } catch (Throwable) {}
                }
            }
            $message = 'Релиз модпака удалён.';
        } elseif ($action === 'revoke_tokens') {
            db()->exec('UPDATE launcher_auth_tokens SET revoked_at=NOW() WHERE revoked_at IS NULL');
            $message = 'Все активные сессии лаунчера завершены.';
        } elseif ($action === 'resolve_crash') {
            db()->prepare('UPDATE launcher_crash_reports SET resolved_at=NOW() WHERE id=?')->execute([(int) ($_POST['id'] ?? 0)]);
            $message = 'Отчёт отмечен обработанным.';
        }
    } catch (JsonException $exception) {
        $error = 'Manifest.json содержит некорректный JSON.';
    } catch (Throwable $exception) {
        $error = $exception instanceof RuntimeException || $exception instanceof InvalidArgumentException
            ? $exception->getMessage()
            : 'Не удалось выполнить операцию.';
        error_log('Admin launcher [' . request_id() . ']: ' . $exception->getMessage());
    }
}

try {
    if (db_table_exists('servers')) $servers = db()->query('SELECT id,name,slug,version,loader,loader_version,ram_min,ram_recommended FROM servers ORDER BY sort_order,id')->fetchAll(PDO::FETCH_ASSOC);
    if (db_table_exists('launcher_app_releases')) $appReleases = db()->query('SELECT * FROM launcher_app_releases ORDER BY published_at DESC,id DESC LIMIT 30')->fetchAll(PDO::FETCH_ASSOC);
    if (db_table_exists('modpack_releases')) $modpackReleases = db()->query('SELECT mr.*,s.name AS server_name,s.slug FROM modpack_releases mr INNER JOIN servers s ON s.id=mr.server_id ORDER BY mr.created_at DESC,mr.id DESC LIMIT 50')->fetchAll(PDO::FETCH_ASSOC);
    if (db_table_exists('launcher_crash_reports')) $crashReports = db()->query('SELECT r.*,u.username FROM launcher_crash_reports r LEFT JOIN users u ON u.id=r.user_id ORDER BY r.id DESC LIMIT 20')->fetchAll(PDO::FETCH_ASSOC);
    if (db_table_exists('launcher_events')) $launcherEvents = db()->query('SELECT e.*,u.username FROM launcher_events e LEFT JOIN users u ON u.id=e.user_id ORDER BY e.id DESC LIMIT 30')->fetchAll(PDO::FETCH_ASSOC);
    if (db_table_exists('launcher_auth_tokens')) $activeTokens = (int) db()->query('SELECT COUNT(*) FROM launcher_auth_tokens WHERE revoked_at IS NULL AND refresh_expires_at>NOW()')->fetchColumn();
} catch (Throwable $exception) {
    $error = 'Не удалось получить данные лаунчера.';
    error_log('Admin launcher load [' . request_id() . ']: ' . $exception->getMessage());
}

require_once app_path('includes/header.php');
?>
<main class="dw-account-page">
<div class="container">
<section class="dw-account-hero"><div><span class="dw-eyebrow"><i class="fas fa-rocket"></i> Launcher Backend</span><h1 class="dw-account-title">DeepWorld Launcher</h1><p class="dw-account-email">Приложение, клиенты серверов и диагностика запусков.</p></div><a class="btn btn-outline" href="/pages/admin.php"><i class="fas fa-arrow-left"></i> К панели</a></section>
<?php if ($message): ?><div class="dw-alert dw-alert-success"><i class="fas fa-circle-check"></i><div><?= e($message) ?></div></div><?php endif; ?>
<?php if ($error): ?><div class="dw-alert dw-alert-error"><i class="fas fa-circle-exclamation"></i><div><?= e($error) ?></div></div><?php endif; ?>

<section class="dw-stat-grid" style="margin:22px 0">
<div class="dw-stat-card"><span class="dw-stat-icon"><i class="fas fa-desktop"></i></span><span class="dw-stat-value"><?= count($appReleases) ?></span><span class="dw-stat-label">Релизов приложения</span></div>
<div class="dw-stat-card"><span class="dw-stat-icon"><i class="fas fa-cubes"></i></span><span class="dw-stat-value"><?= count($modpackReleases) ?></span><span class="dw-stat-label">Клиентов серверов</span></div>
<div class="dw-stat-card"><span class="dw-stat-icon"><i class="fas fa-laptop"></i></span><span class="dw-stat-value"><?= $activeTokens ?></span><span class="dw-stat-label">Активных устройств</span></div>
<div class="dw-stat-card"><span class="dw-stat-icon"><i class="fas fa-bug"></i></span><span class="dw-stat-value"><?= count(array_filter($crashReports, fn($r) => empty($r['resolved_at']))) ?></span><span class="dw-stat-label">Новых ошибок</span></div>
<div class="dw-stat-card"><span class="dw-stat-icon"><i class="fas fa-robot"></i></span><span class="dw-stat-value"><?= $publisherConfigured ? 'ON' : 'OFF' ?></span><span class="dw-stat-label">Автопубликация</span></div>
</section>

<div class="dw-alert <?= $publisherConfigured ? 'dw-alert-success' : 'dw-alert-warning' ?>"><i class="fas <?= $publisherConfigured ? 'fa-circle-check' : 'fa-triangle-exclamation' ?>"></i><div><strong>Автоматическая публикация релизов <?= $publisherConfigured ? 'включена' : 'не настроена' ?>.</strong><br><?= $publisherConfigured ? 'GitHub Actions может отправлять manifest.json в API сайта через /api/launcher/v1/publish.php.' : 'Добавьте LAUNCHER_PUBLISH_TOKEN в config/local.php и в GitHub Secret с именем DEEPWORLD_LAUNCHER_PUBLISH_TOKEN.' ?></div></div>

<section class="dw-settings-card">
<div class="dw-section-heading"><div><span class="dw-section-kicker">Desktop-приложение</span><h2>Новый релиз лаунчера</h2><p>Файл можно хранить на сайте, CDN или в другом HTTPS-хранилище.</p></div></div>
<form method="post" data-loading-form><?= csrf_field() ?><input type="hidden" name="action" value="save_app_release">
<div class="dw-form-grid">
<div class="dw-field"><label>Версия</label><input name="version" required placeholder="0.1.0"></div>
<div class="dw-field"><label>Канал</label><select name="channel"><?php foreach (launcher_channel_labels() as $key=>$label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select></div>
<div class="dw-field"><label>Платформа</label><select name="platform"><?php foreach (launcher_platform_labels() as $key=>$label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select></div>
<div class="dw-field"><label>Название</label><input name="title" placeholder="Первый тестовый релиз"></div>
<div class="dw-field"><label>Ссылка на файл</label><input name="download_url" required placeholder="https://cdn.deepworld.site/launcher/setup.exe"></div>
<div class="dw-field"><label>SHA-256</label><input name="sha256" required maxlength="64" placeholder="64 символа"></div>
<div class="dw-field"><label>Размер, байт</label><input type="number" min="0" name="file_size" value="0"></div>
<div class="dw-field"><label>Минимальная поддерживаемая версия</label><input name="minimum_supported_version" placeholder="0.1.0"></div>
</div>
<div class="dw-field" style="margin-top:16px"><label>Описание изменений</label><textarea name="changelog" rows="4"></textarea></div>
<div style="display:flex;gap:18px;flex-wrap:wrap;margin-top:16px"><label class="dw-check"><input type="checkbox" name="is_published"><span>Опубликовать</span></label><label class="dw-check"><input type="checkbox" name="is_mandatory"><span>Обязательное обновление</span></label></div>
<div class="dw-public-actions" style="justify-content:flex-start"><button class="btn btn-primary" type="submit"><i class="fas fa-cloud-arrow-up"></i> Добавить релиз</button></div>
</form>
</section>

<section class="dw-settings-card">
<div class="dw-section-heading"><div><span class="dw-section-kicker">Серверы</span><h2>Публикация клиента</h2><p>Загрузите manifest.json клиента сервера. Технически это описание файлов сборки — для игрока это просто «клиент сервера».</p></div><a class="btn btn-outline" href="/api/launcher/v1/health.php" target="_blank">Проверить API</a></div>
<form method="post" enctype="multipart/form-data" data-loading-form><?= csrf_field() ?><input type="hidden" name="action" value="save_modpack_release">
<div class="dw-form-grid">
<div class="dw-field"><label>Сервер</label><select name="server_id" required><?php foreach ($servers as $server): ?><option value="<?= (int)$server['id'] ?>"><?= e($server['name']) ?> (<?= e($server['slug']) ?>)</option><?php endforeach; ?></select></div>
<div class="dw-field"><label>Версия сборки</label><input name="release_version" required placeholder="0.1.0"></div>
<div class="dw-field"><label>Канал</label><select name="channel"><?php foreach (launcher_channel_labels() as $key=>$label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select></div>
<div class="dw-field"><label>Статус</label><select name="status"><option value="draft">Черновик</option><option value="published">Опубликован</option><option value="archived">Архив</option></select></div>
<div class="dw-field"><label>Minecraft</label><input name="minecraft_version" placeholder="1.21.1"></div>
<div class="dw-field"><label>Загрузчик</label><input name="loader" placeholder="NeoForge"></div>
<div class="dw-field"><label>Версия загрузчика</label><input name="loader_version" placeholder="21.1.x"></div>
<div class="dw-field"><label>Java</label><input type="number" min="8" max="30" name="java_major" value="21"></div>
<div class="dw-field"><label>Минимум RAM, ГБ</label><input type="number" min="2" max="64" name="ram_min" value="6"></div>
<div class="dw-field"><label>Рекомендуемая RAM, ГБ</label><input type="number" min="2" max="64" name="ram_recommended" value="8"></div>
<div class="dw-field"><label>Manifest.json (schema 2 или 3)</label><input type="file" name="manifest" accept="application/json,.json" required><small>Перед публикацией проверьте через launcher/tools/validate_manifest.py.</small></div>
</div>
<div class="dw-field" style="margin-top:16px"><label>Изменения сборки</label><textarea name="changelog" rows="4"></textarea></div>
<label class="dw-check" style="margin-top:16px"><input type="checkbox" name="is_mandatory"><span>Обязательное обновление сборки</span></label>
<div class="dw-public-actions" style="justify-content:flex-start"><button class="btn btn-primary" type="submit"><i class="fas fa-box-archive"></i> Сохранить клиент</button></div>
</form>
</section>

<section class="dw-panel" style="margin-top:22px"><div class="dw-panel-heading"><h2>Опубликованные версии приложения</h2></div><div class="dw-version-list">
<?php foreach ($appReleases as $release): ?><article class="dw-version-card"><div><h3><?= e($release['version']) ?> · <?= e(launcher_platform_labels()[$release['platform']] ?? $release['platform']) ?></h3><span><?= e($release['channel']) ?> · <?= !empty($release['is_published'])?'Опубликован':'Черновик' ?><?= !empty($release['is_mandatory'])?' · обязательный':'' ?></span></div><time><?= e((string)($release['published_at'] ?? $release['created_at'])) ?></time><p><?= nl2br(e((string)$release['changelog'])) ?></p><div class="dw-public-actions" style="justify-content:flex-start"><a class="btn btn-outline" href="<?= e($release['download_url']) ?>">Файл</a><form method="post" onsubmit="return confirm('Удалить релиз?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_app_release"><input type="hidden" name="id" value="<?= (int)$release['id'] ?>"><button class="btn btn-outline" type="submit">Удалить</button></form></div></article><?php endforeach; ?>
<?php if (!$appReleases): ?><div class="dw-empty-state"><p>Релизов приложения пока нет.</p></div><?php endif; ?></div></section>

<section class="dw-panel" style="margin-top:22px"><div class="dw-panel-heading"><h2>Опубликованные клиенты</h2></div><div class="dw-version-list">
<?php foreach ($modpackReleases as $release): ?><article class="dw-version-card"><div><h3><?= e($release['server_name']) ?> · <?= e($release['release_version']) ?></h3><span><?= e($release['channel']) ?> · <?= e($release['status']) ?> · <?= number_format((int)$release['total_size']/1024/1024,1,',',' ') ?> МБ · <?= (int)$release['total_files'] ?> файлов</span></div><time><?= e((string)($release['published_at'] ?? $release['created_at'])) ?></time><p><?= nl2br(e((string)$release['changelog'])) ?></p><div class="dw-public-actions" style="justify-content:flex-start"><form method="post" onsubmit="return confirm('Удалить клиент сервера?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_modpack_release"><input type="hidden" name="id" value="<?= (int)$release['id'] ?>"><button class="btn btn-outline" type="submit">Удалить</button></form></div></article><?php endforeach; ?>
<?php if (!$modpackReleases): ?><div class="dw-empty-state"><p>Клиенты серверов ещё не опубликованы.</p></div><?php endif; ?></div></section>

<section class="dw-panel" style="margin-top:22px"><div class="dw-panel-heading"><h2>Последние события лаунчера</h2></div><div class="dw-activity-list">
<?php foreach ($launcherEvents as $event): ?><article class="dw-activity-item"><span class="dw-activity-dot"></span><div><strong><?= e($event['event_type']) ?> · <?= e($event['username'] ?? 'Гость') ?></strong><time><?= e($event['created_at']) ?><?= !empty($event['server_slug']) ? ' · ' . e($event['server_slug']) : '' ?><?= !empty($event['app_version']) ? ' · v' . e($event['app_version']) : '' ?></time><?php if (!empty($event['message'])): ?><p><?= e(mb_substr((string)$event['message'],0,240)) ?></p><?php endif; ?></div></article><?php endforeach; ?>
<?php if (!$launcherEvents): ?><div class="dw-empty-state"><p>Телеметрия появится после первого запуска production-лаунчера.</p></div><?php endif; ?></div></section>

<section class="dw-panel" style="margin-top:22px"><div class="dw-panel-heading"><h2>Последние ошибки лаунчера</h2><form method="post" onsubmit="return confirm('Завершить все сессии лаунчера?')"><?= csrf_field() ?><input type="hidden" name="action" value="revoke_tokens"><button class="btn btn-outline" type="submit">Завершить <?= $activeTokens ?> сессий</button></form></div><div class="dw-activity-list">
<?php foreach ($crashReports as $report): ?><article class="dw-activity-item"><span class="dw-activity-dot"></span><div><strong>#<?= (int)$report['id'] ?> · <?= e($report['username'] ?? 'Игрок') ?> · <?= e($report['title']) ?></strong><time><?= e($report['created_at']) ?> · <?= e($report['server_slug'] ?? '') ?></time><p><?= e(mb_substr((string)$report['message'],0,240)) ?></p><?php if (empty($report['resolved_at'])): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="resolve_crash"><input type="hidden" name="id" value="<?= (int)$report['id'] ?>"><button class="btn btn-outline" type="submit">Обработано</button></form><?php endif; ?></div></article><?php endforeach; ?>
<?php if (!$crashReports): ?><div class="dw-empty-state"><p>Отчётов об ошибках нет.</p></div><?php endif; ?></div></section>
</div></main>
<?php require_once app_path('includes/footer.php'); ?>
