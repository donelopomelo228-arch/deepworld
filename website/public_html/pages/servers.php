<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/server_catalog.php');

$pageTitle = 'Серверы DeepWorld';
$pageDescription = 'Серверы DeepWorld: модовые направления с установкой через официальный лаунчер.';
$servers = deepworld_server_catalog();
$statusLabels = deepworld_server_status_labels();
$onlinePlayers = array_sum(array_map(static fn(array $server): int => $server['status'] === 'online' ? (int)$server['player_count'] : 0, $servers));
$categories = array_values(array_unique(array_map(static fn(array $server): string => (string)$server['category'], $servers)));
$versions = array_values(array_unique(array_map(static fn(array $server): string => (string)$server['version'], $servers)));

$grouped = [];
foreach ($servers as $server) $grouped[(string)$server['version']][] = $server;
uksort($grouped, static fn(string $a, string $b): int => version_compare($b, $a));
require_once app_path('includes/header.php');
?>
<main class="dw-public-page">
    <section class="dw-public-hero dw-modpack-hero">
        <div class="container dw-public-hero-inner">
            <span class="dw-section-kicker">Игровые серверы</span>
            <h1>Модовые серверы</h1>
            <p>Каждый сервер DeepWorld — свой мир и клиент. Скачайте лаунчер, выберите направление и играйте без ручной установки модов.</p>
            <div class="dw-inline-stats">
                <div><strong><?= count($servers) ?></strong><span>серверов</span></div>
                <div><strong data-online-total><?= $onlinePlayers ?></strong><span>игроков онлайн</span></div>
                <div><strong><?= count($versions) ?></strong><span>версий Minecraft</span></div>
            </div>
            <div class="dw-public-actions" style="margin-top:1.25rem">
                <a class="btn btn-primary" href="/pages/launcher.php"><i class="fas fa-download"></i> Скачать лаунчер</a>
            </div>
        </div>
    </section>

    <div class="container dw-public-content">
        <section class="dw-modpack-toolbar" aria-label="Фильтры серверов">
            <div class="dw-modpack-filter-group">
                <button class="dw-filter-button active" type="button" data-server-filter="all">Все серверы</button>
                <?php foreach ($categories as $category): ?>
                    <button class="dw-filter-button" type="button" data-server-filter="<?= e(mb_strtolower($category)) ?>"><?= e($category) ?></button>
                <?php endforeach; ?>
            </div>
            <button class="btn btn-outline" type="button" data-refresh-servers><i class="fas fa-rotate"></i> Обновить статусы</button>
        </section>

        <div data-server-status-list>
            <?php foreach ($grouped as $version => $items): ?>
                <section class="dw-public-section dw-version-group" data-server-version-group>
                    <div class="dw-version-heading">
                        <div><span class="dw-section-kicker">Minecraft</span><h2><?= e($version) ?></h2></div>
                        <span><?= count($items) ?> <?= count($items) === 1 ? 'сервер' : 'сервера' ?></span>
                    </div>
                    <div class="dw-modpack-grid">
                        <?php foreach ($items as $server):
                            $status = (string)$server['status'];
                            $features = array_slice((array)$server['features'], 0, 3);
                        ?>
                            <article class="dw-modpack-card<?= $server['is_featured'] ? ' is-featured' : '' ?>"
                                     data-server-id="<?= (int)$server['id'] ?>"
                                     data-status="<?= e($status) ?>"
                                     data-server-card
                                     data-category="<?= e(mb_strtolower((string)$server['category'])) ?>">
                                <?php if ($server['is_featured']): ?><span class="dw-modpack-featured"><i class="fas fa-star"></i> Рекомендуем</span><?php endif; ?>
                                <div class="dw-modpack-card-top">
                                    <div class="dw-modpack-icon"><i class="fas <?= e((string)$server['icon']) ?>"></i></div>
                                    <span class="dw-status-badge is-<?= e($status) ?>" data-server-status><?= e($statusLabels[$status] ?? 'Неизвестно') ?></span>
                                </div>
                                <div class="dw-modpack-title-row">
                                    <div>
                                        <span class="dw-modpack-category"><?= e((string)$server['category']) ?></span>
                                        <h2><?= e((string)$server['name']) ?></h2>
                                    </div>
                                    <strong><?= e((string)$server['version']) ?></strong>
                                </div>
                                <p class="dw-modpack-tagline"><?= e((string)$server['tagline']) ?></p>
                                <div class="dw-tag-list">
                                    <?php foreach ($features as $feature): ?><span><?= e($feature) ?></span><?php endforeach; ?>
                                </div>
                                <div class="dw-modpack-specs">
                                    <div><i class="fas fa-layer-group"></i><span>Загрузчик</span><strong><?= e((string)$server['loader']) ?></strong></div>
                                    <div><i class="fas fa-cubes"></i><span>Модификаций</span><strong><?= (int)$server['mod_count'] ?: 'Уточняется' ?></strong></div>
                                    <div><i class="fas fa-memory"></i><span>Рекомендуется</span><strong><?= (int)$server['ram_recommended'] ?> ГБ RAM</strong></div>
                                    <div><i class="fas fa-users"></i><span>Игроки</span><strong data-server-players><?= (int)$server['player_count'] ?>/<?= (int)$server['max_players'] ?></strong></div>
                                </div>
                                <div class="dw-modpack-actions">
                                    <a class="btn btn-primary" href="<?= e((string)$server['detail_url']) ?>"><i class="fas fa-circle-info"></i> Подробнее</a>
                                    <a class="btn btn-outline" href="<?= e((string)$server['monitoring_url']) ?>"><i class="fas fa-signal"></i> Мониторинг</a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>

        <section class="dw-cta-card">
            <div><span class="dw-section-kicker">Первый запуск</span><h2>Клиент сервера ставится через лаунчер</h2><p>Не скачивайте моды вручную. Официальный лаунчер подберёт Java, Forge и файлы выбранного сервера.</p></div>
            <div class="dw-public-actions">
                <a class="btn btn-primary" href="/pages/launcher.php"><i class="fas fa-download"></i> Скачать лаунчер</a>
                <a class="btn btn-outline" href="/api/register.php"><i class="fas fa-user-plus"></i> Регистрация</a>
            </div>
        </section>
    </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
