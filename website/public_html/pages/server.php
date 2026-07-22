<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/server_catalog.php');

$slug = trim((string)($_GET['slug'] ?? ''));
$server = deepworld_find_server($slug);
if (!$server) {
    http_response_code(404);
    require app_path('pages/404.php');
    exit;
}
$statusLabels = deepworld_server_status_labels();
$status = (string)$server['status'];
$pageTitle = $server['name'] . ' ' . $server['version'] . ' — DeepWorld';
$pageDescription = (string)($server['tagline'] ?: $server['description']);
$wipeDate = $server['wipe_date'] ? date('d.m.Y', strtotime((string)$server['wipe_date'])) : 'Не объявлена';
$descriptionParagraphs = preg_split('/\R{2,}/u', trim((string)$server['full_description'])) ?: [];
require_once app_path('includes/header.php');
?>
<main class="dw-public-page">
    <section class="dw-server-detail-hero">
        <div class="container">
            <a class="dw-back-link" href="/pages/servers.php"><i class="fas fa-arrow-left"></i> Все серверы</a>
            <div class="dw-server-detail-head">
                <div class="dw-server-detail-icon"><i class="fas <?= e((string)$server['icon']) ?>"></i></div>
                <div class="dw-server-detail-copy">
                    <div class="dw-server-detail-badges">
                        <span class="dw-modpack-category"><?= e((string)$server['category']) ?></span>
                        <span class="dw-status-badge is-<?= e($status) ?>"><?= e($statusLabels[$status] ?? 'Неизвестно') ?></span>
                    </div>
                    <h1><?= e((string)$server['name']) ?> <span><?= e((string)$server['version']) ?></span></h1>
                    <p><?= e((string)$server['tagline']) ?></p>
                    <div class="dw-public-actions">
                        <a class="btn btn-primary" href="/pages/launcher.php"><i class="fas fa-play"></i> Открыть лаунчер</a>
                        <a class="btn btn-outline" href="<?= e((string)$server['monitoring_url']) ?>"><i class="fas fa-signal"></i> Мониторинг</a>
                        <button class="btn btn-outline" type="button" data-copy="<?= e((string)$server['address']) ?>"><i class="fas fa-copy"></i> Скопировать адрес</button>
                    </div>
                </div>
                <div class="dw-server-online-panel">
                    <span>Сейчас на сервере</span>
                    <strong><?= (int)$server['player_count'] ?><small>/<?= (int)$server['max_players'] ?></small></strong>
                    <div class="dw-online-bar"><span style="width:<?= min(100, (int)round(((int)$server['player_count'] / max(1, (int)$server['max_players'])) * 100)) ?>%"></span></div>
                </div>
            </div>
        </div>
    </section>

    <div class="container dw-server-detail-content">
        <nav class="dw-server-section-nav" aria-label="Разделы страницы">
            <a href="#description">Описание</a>
            <a href="#mods">Модификации</a>
            <a href="#progression">Прогрессия</a>
            <a href="#requirements">Требования</a>
            <a href="<?= e((string)$server['monitoring_url']) ?>">Мониторинг</a>
        </nav>

        <section class="dw-server-facts" aria-label="Характеристики сервера">
            <div><i class="fas fa-cube"></i><span>Версия</span><strong>Minecraft <?= e((string)$server['version']) ?></strong></div>
            <div><i class="fas fa-layer-group"></i><span>Загрузчик</span><strong><?= e((string)$server['loader']) ?> <?= e((string)$server['loader_version']) ?></strong></div>
            <div><i class="fas fa-cubes"></i><span>Модификаций</span><strong><?= (int)$server['mod_count'] ?: 'Уточняется' ?></strong></div>
            <div><i class="fas fa-gauge-high"></i><span>Сложность</span><strong><?= e((string)$server['difficulty']) ?></strong></div>
            <div><i class="fas fa-shield-halved"></i><span>PvP</span><strong><?= e((string)$server['pvp_mode']) ?></strong></div>
            <div><i class="fas fa-map"></i><span>Размер мира</span><strong><?= e((string)$server['map_size']) ?></strong></div>
            <div><i class="fas fa-rotate"></i><span>Последний вайп</span><strong><?= e($wipeDate) ?></strong></div>
            <div><i class="fas fa-code-branch"></i><span>Версия сборки</span><strong><?= e((string)$server['modpack_version']) ?></strong></div>
        </section>

        <div class="dw-server-detail-layout">
            <div class="dw-server-detail-main">
                <section id="description" class="dw-server-detail-section">
                    <span class="dw-section-kicker">О сборке</span>
                    <h2>От первых шагов до эндгейма</h2>
                    <?php foreach ($descriptionParagraphs as $paragraph): ?><p><?= nl2br(e(trim($paragraph))) ?></p><?php endforeach; ?>
                    <?php if ($server['features']): ?>
                        <div class="dw-feature-pills"><?php foreach ($server['features'] as $feature): ?><span><i class="fas fa-check"></i><?= e($feature) ?></span><?php endforeach; ?></div>
                    <?php endif; ?>
                </section>

                <section id="mods" class="dw-server-detail-section">
                    <div class="dw-section-heading"><div><span class="dw-section-kicker">Основа сборки</span><h2>Ключевые модификации</h2></div><span class="dw-muted-label">Полный список установит лаунчер</span></div>
                    <div class="dw-key-mod-grid">
                        <?php foreach ($server['key_mods'] as $index => $mod): ?>
                            <article><span><?= str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) ?></span><strong><?= e($mod) ?></strong></article>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section id="progression" class="dw-server-detail-section">
                    <span class="dw-section-kicker">Путь игрока</span>
                    <h2>Как развивается игровой процесс</h2>
                    <div class="dw-progression-list">
                        <?php foreach ($server['progression_steps'] as $index => $step): ?>
                            <article><span><?= $index + 1 ?></span><div><h3>Этап <?= $index + 1 ?></h3><p><?= e($step) ?></p></div></article>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>

            <aside class="dw-server-detail-aside">
                <section id="requirements" class="dw-server-side-card">
                    <span class="dw-section-kicker">Системные требования</span>
                    <h2>Перед запуском</h2>
                    <dl>
                        <div><dt>Минимум памяти</dt><dd><?= (int)$server['ram_min'] ?> ГБ RAM</dd></div>
                        <div><dt>Рекомендуется</dt><dd><?= (int)$server['ram_recommended'] ?> ГБ RAM</dd></div>
                        <div><dt>Java</dt><dd>Настроит лаунчер</dd></div>
                        <div><dt>Установка модов</dt><dd>Автоматически</dd></div>
                    </dl>
                </section>
                <section class="dw-server-side-card">
                    <span class="dw-section-kicker">Подключение</span>
                    <h2>Через лаунчер</h2>
                    <p>Для модовых серверов рекомендуется запуск только через официальный клиент DeepWorld.</p>
                    <a class="btn btn-primary" href="/pages/launcher.php"><i class="fas fa-download"></i> Скачать лаунчер</a>
                    <div class="dw-server-address"><span><?= e((string)$server['address']) ?></span><button type="button" data-copy="<?= e((string)$server['address']) ?>"><i class="fas fa-copy"></i></button></div>
                </section>
            </aside>
        </div>
    </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
