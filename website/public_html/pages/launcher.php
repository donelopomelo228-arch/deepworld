<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'DeepWorld Launcher';
$pageDescription = 'Официальный лаунчер модовых серверов DeepWorld: авторизация, установка сборок, проверка файлов и запуск.';

$releases = [];
$versions = [];
$modpacks = [];
try {
    if (db_table_exists('launcher_app_releases')) {
        foreach (array_keys(launcher_platform_labels()) as $platform) {
            $stmt = db()->prepare(
                "SELECT * FROM launcher_app_releases WHERE platform=? AND channel='stable' AND is_published=1
                 ORDER BY published_at DESC,id DESC LIMIT 1"
            );
            $stmt->execute([$platform]);
            if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) $releases[$platform] = $row;
        }
    }
    if (db_table_exists('launcher_app_releases')) {
        $versions = db()->query(
            "SELECT version,MAX(title) AS title,MAX(channel) AS type,MAX(changelog) AS changelog,MAX(published_at) AS release_date
             FROM launcher_app_releases WHERE is_published=1 GROUP BY version ORDER BY release_date DESC LIMIT 6"
        )->fetchAll(PDO::FETCH_ASSOC);
    } elseif (db_table_exists('launcher_versions')) {
        $versions = db()->query('SELECT * FROM launcher_versions ORDER BY release_date DESC,id DESC LIMIT 6')->fetchAll(PDO::FETCH_ASSOC);
    }
    $modpacks = launcher_catalog('stable');
} catch (Throwable $exception) {
    error_log('Launcher page [' . request_id() . ']: ' . $exception->getMessage());
}

require_once app_path('includes/header.php');
?>
<main class="dw-public-page">
<section class="dw-public-hero"><div class="container dw-public-hero-inner">
<span class="dw-section-kicker">DeepWorld Launcher</span>
<h1>Установка модпаков без ручной настройки</h1>
<p>Официальное приложение DeepWorld: вход в аккаунт, автоматическая Java, установка и восстановление модпаков, безопасный запуск Minecraft и обновления.</p>
<div class="dw-public-actions">
<?php foreach (launcher_platform_labels() as $platform => $label): ?>
<?php if (!empty($releases[$platform])): ?><a class="btn btn-primary" href="<?= e($releases[$platform]['download_url']) ?>"><i class="fas fa-download"></i> <?= e($label) ?> · <?= e($releases[$platform]['version']) ?></a>
<?php else: ?><button class="btn btn-outline" type="button" disabled><i class="fas fa-hourglass-half"></i> <?= e($label) ?> — готовится</button><?php endif; ?>
<?php endforeach; ?>
</div>
<div class="dw-inline-stats"><div><strong>5</strong><span>аккаунтов на устройстве</span></div><div><strong>SHA-256</strong><span>контроль каждого файла</span></div><div><strong>Stable / Beta</strong><span>каналы сборок</span></div></div>
</div></section>
<div class="container dw-public-content">
<section class="dw-public-section"><div class="dw-section-heading"><div><span class="dw-section-kicker">Production-возможности</span><h2>Всё необходимое для запуска</h2></div></div>
<div class="dw-public-grid dw-public-grid-3">
<article class="dw-content-card"><span class="dw-card-icon"><i class="fas fa-fingerprint"></i></span><h3>DeepWorld ID</h3><p>Лаунчер использует отдельные короткоживущие токены и не хранит пароль пользователя.</p></article>
<article class="dw-content-card"><span class="dw-card-icon"><i class="fas fa-box-open"></i></span><h3>Манифесты модпаков</h3><p>Файлы, версии Java, память и профиль запуска описываются отдельным manifest.json.</p></article>
<article class="dw-content-card"><span class="dw-card-icon"><i class="fas fa-wand-magic-sparkles"></i></span><h3>Восстановление клиента</h3><p>Повреждённые и устаревшие файлы определяются по контрольным суммам и загружаются повторно.</p></article>
</div></section>

<section class="dw-public-section"><div class="dw-section-heading"><div><span class="dw-section-kicker">Каталог</span><h2>Модовые миры в лаунчере</h2></div></div>
<div class="dw-server-grid">
<?php foreach ($modpacks as $pack): ?><article class="dw-server-card"><div class="dw-server-card-top"><span class="dw-server-icon"><i class="fas <?= e($pack['icon']) ?>"></i></span><span class="dw-status-badge <?= !empty($pack['release']) ? 'is-online' : 'is-development' ?>"><?= !empty($pack['release']) ? 'Доступен в каталоге' : 'Манифест готовится' ?></span></div><h3><?= e($pack['name']) ?></h3><p><?= e($pack['tagline']) ?></p><div class="dw-server-meta"><span><?= e($pack['minecraft']) ?></span><span><?= e($pack['loader']) ?></span><span><?= (int)$pack['mod_count'] ?> модов</span><span><?= (int)$pack['ram_recommended'] ?> ГБ RAM</span></div><?php if (!empty($pack['release'])): ?><small>Сборка <?= e($pack['release']['version']) ?> · <?= number_format((int)$pack['release']['total_size']/1024/1024,1,',',' ') ?> МБ</small><?php endif; ?></article><?php endforeach; ?>
</div></section>

<section class="dw-public-section"><div class="dw-section-heading"><div><span class="dw-section-kicker">Как начать играть</span><h2>Три шага до модового мира</h2></div></div><div class="dw-step-grid"><article><span>1</span><h3>Скачайте лаунчер</h3><p>Выберите установщик для своей операционной системы и войдите через DeepWorld ID.</p></article><article><span>2</span><h3>Выберите модпак</h3><p>Лаунчер сам установит нужную Java, проверит файлы и скачает только изменения.</p></article><article><span>3</span><h3>Нажмите «Играть»</h3><p>Перед запуском создаётся отдельная короткая игровая сессия, а ошибки сохраняются в журнал.</p></article></div></section>

<section class="dw-public-section"><div class="dw-section-heading"><div><span class="dw-section-kicker">Релизы</span><h2>История версий</h2></div></div><div class="dw-version-list">
<?php if ($versions): foreach ($versions as $version): ?><article class="dw-version-card"><div><h3>Версия <?= e($version['version']) ?></h3><span><?= e($version['type']) ?> · <?= e($version['title'] ?? '') ?></span></div><time><?= e(date('d.m.Y', strtotime((string)$version['release_date']))) ?></time><p><?= nl2br(e((string)$version['changelog'])) ?></p></article><?php endforeach; else: ?><div class="dw-empty-state"><i class="fas fa-code-branch"></i><h3>Desktop-релиз ещё не опубликован</h3><p>Установщик ещё не опубликован администратором. После публикации он появится здесь автоматически.</p></div><?php endif; ?></div></section>
</div></main>
<?php require_once app_path('includes/footer.php'); ?>
