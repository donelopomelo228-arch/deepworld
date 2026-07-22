<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/database_schema.php');
require_once app_path('includes/server_catalog.php');
require_admin();

$pageTitle = 'Модовые серверы — DeepWorld';
$pageDescription = 'Управление модовыми сборками DeepWorld.';
$pageRobots = 'noindex,nofollow';
$message = '';
$error = '';

$requiredServerColumns = array_keys(deepworld_required_columns()['servers'] ?? []);
$schemaReady = db_table_exists('servers');
if ($schemaReady) {
    foreach ($requiredServerColumns as $column) {
        if (!db_column_exists('servers', $column)) { $schemaReady = false; break; }
    }
}
if (!$schemaReady) $error = 'Структуру таблицы servers необходимо обновить перед редактированием модовых сборок.';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $schemaReady) {
    verify_csrf_or_fail();
    $action = (string)($_POST['action'] ?? 'save');
    $id = max(0, (int)($_POST['id'] ?? 0));
    try {
        if ($action === 'delete') {
            if ($id < 1) throw new RuntimeException('Сервер не выбран.');
            db()->prepare('DELETE FROM servers WHERE id = ?')->execute([$id]);
            $message = 'Карточка сервера удалена.';
        } else {
            $name = trim((string)($_POST['name'] ?? ''));
            $slug = strtolower(trim((string)($_POST['slug'] ?? '')));
            $slug = trim((string)preg_replace('/[^a-z0-9-]+/', '-', $slug), '-');
            if ($slug === '') $slug = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
            $tagline = trim((string)($_POST['tagline'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            $fullDescription = trim((string)($_POST['full_description'] ?? ''));
            $ip = trim((string)($_POST['ip_address'] ?? ''));
            $port = (int)($_POST['port'] ?? 25565);
            $status = (string)($_POST['status'] ?? 'development');
            $players = max(0, (int)($_POST['player_count'] ?? 0));
            $maxPlayers = max(1, (int)($_POST['max_players'] ?? 100));
            $version = trim((string)($_POST['version'] ?? ''));
            $loader = trim((string)($_POST['loader'] ?? ''));
            $loaderVersion = trim((string)($_POST['loader_version'] ?? ''));
            $modpackVersion = trim((string)($_POST['modpack_version'] ?? ''));
            $category = trim((string)($_POST['category'] ?? ''));
            $modCount = max(0, (int)($_POST['mod_count'] ?? 0));
            $ramMin = max(1, min(64, (int)($_POST['ram_min'] ?? 6)));
            $ramRecommended = max($ramMin, min(64, (int)($_POST['ram_recommended'] ?? 8)));
            $difficulty = trim((string)($_POST['difficulty'] ?? ''));
            $pvpMode = trim((string)($_POST['pvp_mode'] ?? ''));
            $mapSize = trim((string)($_POST['map_size'] ?? ''));
            $wipeDate = trim((string)($_POST['wipe_date'] ?? '')) ?: null;
            $launcherRequired = isset($_POST['launcher_required']) ? 1 : 0;
            $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
            $features = implode("\n", deepworld_parse_list($_POST['features'] ?? ''));
            $keyMods = implode("\n", deepworld_parse_list($_POST['key_mods'] ?? ''));
            $progression = implode("\n", deepworld_parse_list($_POST['progression_steps'] ?? ''));
            $imageUrl = trim((string)($_POST['image_url'] ?? '')) ?: null;
            $icon = trim((string)($_POST['icon'] ?? '')) ?: deepworld_server_icon($category);
            $sort = (int)($_POST['sort_order'] ?? 0);
            $monitorEnabled = isset($_POST['monitor_enabled']) ? 1 : 0;
            $monitorToken = trim((string)($_POST['monitor_token'] ?? ''));
            if ($monitorToken === '') $monitorToken = bin2hex(random_bytes(24));

            if (mb_strlen($name) < 2) throw new RuntimeException('Укажите название сервера.');
            if ($slug === '') throw new RuntimeException('Укажите системный идентификатор.');
            if ($tagline === '') throw new RuntimeException('Добавьте краткий слоган сборки.');
            if ($ip === '') throw new RuntimeException('Укажите адрес сервера.');
            if ($port < 1 || $port > 65535) throw new RuntimeException('Порт должен быть от 1 до 65535.');
            if (!in_array($status, array_keys(deepworld_server_status_labels()), true)) $status = 'development';

            $values = [$name,$slug,$tagline,$description,$fullDescription,$ip,$port,$status,$players,$maxPlayers,$version,$loader,$loaderVersion,$modpackVersion,$category,$modCount,$ramMin,$ramRecommended,$difficulty,$pvpMode,$mapSize,$wipeDate,$launcherRequired,$isFeatured,$features,$keyMods,$progression,$imageUrl,$icon,$sort,$monitorEnabled,$monitorToken];
            if ($id > 0) {
                $sql = 'UPDATE servers SET name=?,slug=?,tagline=?,description=?,full_description=?,ip_address=?,port=?,status=?,player_count=?,max_players=?,version=?,loader=?,loader_version=?,modpack_version=?,category=?,mod_count=?,ram_min=?,ram_recommended=?,difficulty=?,pvp_mode=?,map_size=?,wipe_date=?,launcher_required=?,is_featured=?,features=?,key_mods=?,progression_steps=?,image_url=?,icon=?,sort_order=?,monitor_enabled=?,monitor_token=?,updated_at=NOW() WHERE id=?';
                $values[] = $id;
                db()->prepare($sql)->execute($values);
                $message = 'Модовая сборка обновлена.';
            } else {
                $sql = 'INSERT INTO servers(name,slug,tagline,description,full_description,ip_address,port,status,player_count,max_players,version,loader,loader_version,modpack_version,category,mod_count,ram_min,ram_recommended,difficulty,pvp_mode,map_size,wipe_date,launcher_required,is_featured,features,key_mods,progression_steps,image_url,icon,sort_order,monitor_enabled,monitor_token) VALUES('.implode(',', array_fill(0, 32, '?')).')';
                db()->prepare($sql)->execute($values);
                $message = 'Модовая сборка добавлена.';
            }
        }
    } catch (Throwable $e) {
        $error = $e instanceof RuntimeException ? $e->getMessage() : 'Не удалось сохранить сборку.';
        error_log('Admin modpack servers: ' . $e->getMessage());
    }
}

$editId = max(0, (int)($_GET['edit'] ?? 0));
$servers = deepworld_server_catalog();
$edit = null;
if ($editId) {
    foreach ($servers as $item) {
        if ((int)$item['id'] === $editId) { $edit = $item; break; }
    }
}
$edit = $edit ?: deepworld_server_defaults();
require_once app_path('includes/header.php');
?>
<main class="dw-account-page"><div class="container">
<section class="dw-account-hero"><div><span class="dw-eyebrow"><i class="fas fa-cubes"></i> Администрирование</span><h1 class="dw-account-title">Модовые серверы</h1><p class="dw-account-email">Карточки сборок, характеристики, прогрессия и ключевые модификации.</p></div><div class="dw-public-actions"><a class="btn btn-outline" href="/pages/servers.php">Открыть страницу</a><a class="btn btn-outline" href="/pages/admin.php">К панели</a></div></section>
<?php if ($message): ?><div class="dw-alert dw-alert-success"><i class="fas fa-circle-check"></i><div><?= e($message) ?></div></div><?php endif; ?>
<?php if ($error): ?><div class="dw-alert dw-alert-error"><i class="fas fa-circle-exclamation"></i><div><?= e($error) ?><?php if (!$schemaReady): ?><br><a href="/pages/admin_database.php">Обновить структуру базы данных</a><?php endif; ?></div></div><?php endif; ?>

<?php if ($schemaReady): ?>
<section class="dw-settings-card">
<div class="dw-section-heading"><div><h2><?= $editId ? 'Редактирование сборки' : 'Новая модовая сборка' ?></h2><p style="color:var(--dw-muted)">Описание построено по модели полноценных страниц модовых серверов: характеристики, моды и этапы развития.</p></div><?php if ($editId): ?><a class="btn btn-outline" href="/pages/admin_servers.php">Новая сборка</a><?php endif; ?></div>
<form method="post" data-loading-form>
<?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
<div class="dw-admin-form-section"><h3>Основная информация</h3><div class="dw-form-grid">
<div class="dw-field"><label>Название</label><input name="name" required value="<?= e((string)$edit['name']) ?>" placeholder="DeepWorld Industrial"></div>
<div class="dw-field"><label>Системный идентификатор</label><input name="slug" required value="<?= e((string)$edit['slug']) ?>" placeholder="industrial"></div>
<div class="dw-field dw-field-wide"><label>Краткий слоган</label><input name="tagline" required value="<?= e((string)$edit['tagline']) ?>" placeholder="Автоматизация, энергетика и производственные цепочки"></div>
<div class="dw-field"><label>Направление</label><input name="category" value="<?= e((string)$edit['category']) ?>" placeholder="Технологии"></div>
<div class="dw-field"><label>Иконка Font Awesome</label><input name="icon" value="<?= e((string)$edit['icon']) ?>" placeholder="fa-gears"></div>
<div class="dw-field"><label>Статус</label><select name="status"><?php foreach (deepworld_server_status_labels() as $k=>$v): ?><option value="<?= e($k) ?>" <?= $edit['status']===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
<div class="dw-field"><label>Порядок</label><input type="number" name="sort_order" value="<?= (int)$edit['sort_order'] ?>"></div>
</div>
<div class="dw-field"><label>Описание для карточки</label><textarea name="description" rows="3"><?= e((string)$edit['description']) ?></textarea></div>
<div class="dw-field"><label>Полное описание</label><textarea name="full_description" rows="7" placeholder="Разделяйте абзацы пустой строкой"><?= e((string)$edit['full_description']) ?></textarea></div></div>

<div class="dw-admin-form-section"><h3>Сборка и требования</h3><div class="dw-form-grid">
<div class="dw-field"><label>Minecraft</label><input name="version" value="<?= e((string)$edit['version']) ?>" placeholder="1.21.1"></div>
<div class="dw-field"><label>Загрузчик</label><input name="loader" value="<?= e((string)$edit['loader']) ?>" placeholder="NeoForge"></div>
<div class="dw-field"><label>Версия загрузчика</label><input name="loader_version" value="<?= e((string)$edit['loader_version']) ?>" placeholder="21.1.x"></div>
<div class="dw-field"><label>Версия модпака</label><input name="modpack_version" value="<?= e((string)$edit['modpack_version']) ?>" placeholder="1.0.0"></div>
<div class="dw-field"><label>Количество модов</label><input type="number" min="0" name="mod_count" value="<?= (int)$edit['mod_count'] ?>"></div>
<div class="dw-field"><label>Минимум RAM, ГБ</label><input type="number" min="1" max="64" name="ram_min" value="<?= (int)$edit['ram_min'] ?>"></div>
<div class="dw-field"><label>Рекомендуется RAM, ГБ</label><input type="number" min="1" max="64" name="ram_recommended" value="<?= (int)$edit['ram_recommended'] ?>"></div>
<div class="dw-field"><label>Сложность</label><input name="difficulty" value="<?= e((string)$edit['difficulty']) ?>"></div>
<div class="dw-field"><label>PvP</label><input name="pvp_mode" value="<?= e((string)$edit['pvp_mode']) ?>"></div>
<div class="dw-field"><label>Размер мира</label><input name="map_size" value="<?= e((string)$edit['map_size']) ?>"></div>
<div class="dw-field"><label>Дата вайпа</label><input type="date" name="wipe_date" value="<?= e((string)($edit['wipe_date'] ?? '')) ?>"></div>
<div class="dw-field"><label>Изображение</label><input name="image_url" value="<?= e((string)($edit['image_url'] ?? '')) ?>" placeholder="/assets/images/server.webp"></div>
</div><div class="dw-checkbox-row"><label><input type="checkbox" name="launcher_required" <?= $edit['launcher_required']?'checked':'' ?>> Требуется лаунчер</label><label><input type="checkbox" name="is_featured" <?= $edit['is_featured']?'checked':'' ?>> Рекомендуемая сборка</label></div></div>

<div class="dw-admin-form-section"><h3>Игровое содержание</h3><div class="dw-form-grid">
<div class="dw-field"><label>Особенности — по одной в строке</label><textarea name="features" rows="6"><?= e(implode("\n", (array)$edit['features'])) ?></textarea></div>
<div class="dw-field"><label>Ключевые моды — по одному в строке</label><textarea name="key_mods" rows="6"><?= e(implode("\n", (array)$edit['key_mods'])) ?></textarea></div>
<div class="dw-field dw-field-wide"><label>Этапы прогрессии — по одному в строке</label><textarea name="progression_steps" rows="6"><?= e(implode("\n", (array)$edit['progression_steps'])) ?></textarea></div>
</div></div>

<div class="dw-admin-form-section"><h3>Подключение и мониторинг</h3><div class="dw-form-grid">
<div class="dw-field"><label>IP / домен</label><input name="ip_address" required value="<?= e((string)$edit['ip_address']) ?>"></div>
<div class="dw-field"><label>Порт</label><input type="number" name="port" min="1" max="65535" value="<?= (int)$edit['port'] ?>"></div>
<div class="dw-field"><label>Игроков онлайн</label><input type="number" min="0" name="player_count" value="<?= (int)$edit['player_count'] ?>"></div>
<div class="dw-field"><label>Максимум игроков</label><input type="number" min="1" name="max_players" value="<?= (int)$edit['max_players'] ?>"></div>
<div class="dw-field dw-field-wide"><label>Токен heartbeat</label><div class="dw-copy-row"><input name="monitor_token" value="<?= e((string)($edit['monitor_token'] ?? '')) ?>" placeholder="Сгенерируется при сохранении"><button class="btn btn-outline" type="button" data-copy="<?= e((string)($edit['monitor_token'] ?? '')) ?>"><i class="fas fa-copy"></i></button></div><small>Передавайте его игровому серверу в заголовке Authorization: Bearer TOKEN.</small></div>
</div><div class="dw-checkbox-row"><label><input type="checkbox" name="monitor_enabled" <?= !empty($edit['monitor_enabled'])?'checked':'' ?>> Включить живой мониторинг heartbeat</label></div>
<div class="dw-monitor-endpoint"><strong>Endpoint:</strong> <code>https://deepworld.site/api/server_heartbeat.php</code><p>POST JSON: slug, players, max_players, tps, mspt, memory_used_mb, memory_max_mb, uptime_seconds, loaded_chunks, player_list.</p></div></div>
<div class="dw-public-actions" style="justify-content:flex-start"><button class="btn btn-primary" type="submit"><i class="fas fa-floppy-disk"></i> Сохранить сборку</button></div>
</form></section>

<section class="dw-modpack-grid" style="margin-top:22px">
<?php foreach ($servers as $server): ?>
<article class="dw-modpack-card"><div class="dw-modpack-card-top"><div class="dw-modpack-icon"><i class="fas <?= e((string)$server['icon']) ?>"></i></div><span class="dw-status-badge is-<?= e((string)$server['status']) ?>"><?= e(deepworld_server_status_labels()[$server['status']] ?? 'Неизвестно') ?></span></div><div class="dw-modpack-title-row"><div><span class="dw-modpack-category"><?= e((string)$server['category']) ?></span><h2><?= e((string)$server['name']) ?></h2></div><strong><?= e((string)$server['version']) ?></strong></div><p class="dw-modpack-tagline"><?= e((string)$server['tagline']) ?></p><div class="dw-modpack-actions"><a class="btn btn-outline" href="?edit=<?= (int)$server['id'] ?>">Изменить</a><a class="btn btn-outline" href="<?= e((string)$server['detail_url']) ?>">Просмотр</a><form method="post" onsubmit="return confirm('Удалить сервер?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$server['id'] ?>"><button class="btn btn-outline" type="submit">Удалить</button></form></div></article>
<?php endforeach; ?>
</section>
<?php endif; ?>
</div></main>
<?php require_once app_path('includes/footer.php'); ?>
