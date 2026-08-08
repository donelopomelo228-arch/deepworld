<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = 'Начать играть — DeepWorld Launcher';
$pageDescription = 'Скачайте официальный лаунчер DeepWorld, выберите сервер и зайдите в готовую модовую сборку без ручной настройки.';

$releases = [];
$versions = [];
$servers = [];
try {
    if (db_table_exists('launcher_app_releases')) {
        foreach (array_keys(launcher_platform_labels()) as $platform) {
            $stmt = db()->prepare(
                "SELECT * FROM launcher_app_releases WHERE platform=? AND channel='stable' AND is_published=1
                 ORDER BY published_at DESC,id DESC LIMIT 1"
            );
            $stmt->execute([$platform]);
            if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $releases[$platform] = $row;
            }
        }
        $versions = db()->query(
            "SELECT version,MAX(title) AS title,MAX(channel) AS type,MAX(changelog) AS changelog,MAX(published_at) AS release_date
             FROM launcher_app_releases WHERE is_published=1 GROUP BY version ORDER BY release_date DESC LIMIT 6"
        )->fetchAll(PDO::FETCH_ASSOC);
    } elseif (db_table_exists('launcher_versions')) {
        $versions = db()->query('SELECT * FROM launcher_versions ORDER BY release_date DESC,id DESC LIMIT 6')->fetchAll(PDO::FETCH_ASSOC);
    }

    // Каталог серверов для страницы: сначала alpha (актуальные сборки), иначе stable.
    $servers = launcher_catalog('alpha');
    if ($servers === []) {
        $servers = launcher_catalog('stable');
    }
    if ($servers === [] && function_exists('deepworld_server_catalog')) {
        require_once app_path('includes/server_catalog.php');
        $servers = array_map(static function (array $server): array {
            return [
                'slug' => (string) $server['slug'],
                'name' => (string) $server['name'],
                'tagline' => (string) $server['tagline'],
                'icon' => (string) $server['icon'],
                'minecraft' => (string) $server['version'],
                'loader' => (string) $server['loader'],
                'mod_count' => (int) $server['mod_count'],
                'ram_recommended' => (int) $server['ram_recommended'],
                'server' => [
                    'status' => (string) $server['status'],
                    'players' => (int) $server['player_count'],
                    'max_players' => (int) $server['max_players'],
                ],
                'release' => null,
            ];
        }, array_values(array_filter(
            deepworld_server_catalog(),
            static fn(array $item): bool => in_array((string) $item['slug'], ['industrial', 'arcane', 'arcana'], true)
        )));
    }
} catch (Throwable $exception) {
    error_log('Launcher page [' . request_id() . ']: ' . $exception->getMessage());
}

$statusLabels = [
    'online' => 'Онлайн',
    'offline' => 'Оффлайн',
    'maintenance' => 'Техработы',
    'development' => 'В разработке',
    'planned' => 'Скоро',
];

// Prefer AppImage (double-clickable + icon); fall back to raw ELF via download.php.
$linuxCandidates = [
    'deepworld-launcher-1.1.0-linux-x64.AppImage',
    'deepworld-launcher-1.1.0-linux-x64',
];
foreach ($linuxCandidates as $linuxFile) {
    $linuxFs = app_path('assets/launcher/' . $linuxFile);
    if (!is_file($linuxFs)) {
        continue;
    }
    $linuxRel = '/api/launcher/download.php?file=' . rawurlencode($linuxFile);
    if (empty($releases['linux-x64'])) {
        $shaFile = $linuxFs . '.sha256';
        $sha = is_file($shaFile) ? trim(explode(' ', (string) file_get_contents($shaFile), 2)[0]) : '';
        $releases['linux-x64'] = [
            'version' => '1.1.0',
            'download_url' => $linuxRel,
            'sha256' => $sha,
            'platform' => 'linux-x64',
            'title' => 'DeepWorld Launcher',
        ];
    } else {
        $url = (string) ($releases['linux-x64']['download_url'] ?? '');
        if (str_contains($url, '/assets/launcher/') || str_contains($url, 'deepworld-launcher-1.1.0-linux')) {
            $releases['linux-x64']['download_url'] = $linuxRel;
        }
    }
    break;
}

$windowsFile = 'deepworld-launcher-1.1.0-windows-x64.exe';
$windowsFs = app_path('assets/launcher/' . $windowsFile);
$windowsRel = '/api/launcher/download.php?file=' . rawurlencode($windowsFile);
if (is_file($windowsFs)) {
    if (empty($releases['windows-x64'])) {
        $shaFile = $windowsFs . '.sha256';
        $sha = is_file($shaFile) ? trim(explode(' ', (string) file_get_contents($shaFile), 2)[0]) : '';
        $releases['windows-x64'] = [
            'version' => '1.1.0',
            'download_url' => $windowsRel,
            'sha256' => $sha,
            'platform' => 'windows-x64',
            'title' => 'DeepWorld Launcher',
        ];
    } else {
        $url = (string) ($releases['windows-x64']['download_url'] ?? '');
        if (str_contains($url, 'deepworld-launcher-1.1.0-windows-x64')) {
            $releases['windows-x64']['download_url'] = $windowsRel;
        }
    }
}

// Only primary desktop platforms in the hero — no "готовится" stubs.
$downloadPlatforms = [
    'windows-x64' => 'Windows',
    'linux-x64' => 'Linux',
];

require_once app_path('includes/header.php');
?>
<main class="dw-public-page">
<section class="dw-public-hero"><div class="container dw-public-hero-inner">
<span class="dw-section-kicker">DeepWorld Launcher</span>
<h1>Играйте на серверах DeepWorld</h1>
<p>Один лаунчер — готовые клиенты для наших серверов. Без ручной установки Forge, модов и Java: выбрали сервер и нажали «Играть».</p>
<div class="dw-public-actions">
<?php foreach ($downloadPlatforms as $platform => $label): ?>
<?php if (!empty($releases[$platform])): ?>
<a class="btn btn-primary" href="<?= e($releases[$platform]['download_url']) ?>" download><i class="fas fa-download"></i> Скачать для <?= e($label) ?></a>
<?php endif; ?>
<?php endforeach; ?>
<?php if (empty($releases['windows-x64']) && empty($releases['linux-x64'])): ?>
<p class="dw-muted">Сборки лаунчера скоро появятся здесь.</p>
<?php endif; ?>
</div>
<?php if (!empty($releases['windows-x64']) || !empty($releases['linux-x64'])): ?>
<p class="dw-muted" style="margin-top:1rem;max-width:36rem">Если есть вопросы или неполадки — обратитесь в <a href="/pages/support.php">техническую поддержку</a>.</p>
<?php endif; ?>
</div></section>

<div class="container dw-public-content">
<section class="dw-public-section">
<div class="dw-section-heading"><div><span class="dw-section-kicker">Старт</span><h2>Как начать играть</h2></div></div>
<div class="dw-step-grid">
<article><span>1</span><h3>Регистрация</h3><p>Создайте аккаунт DeepWorld на сайте — тем же логином входите в лаунчер.</p></article>
<article><span>2</span><h3>Скачайте лаунчер</h3><p>Установите официальный клиент для Windows, Linux или macOS только с этой страницы.</p></article>
<article><span>3</span><h3>Выберите сервер</h3><p>В лаунчере откройте нужный сервер, установите клиент и нажмите «Играть».</p></article>
</div>
</section>

<section class="dw-public-section">
<div class="dw-section-heading"><div><span class="dw-section-kicker">Серверы</span><h2>Каталог направлений</h2><p>Каждый сервер — отдельный игровой мир со своим клиентом. Лаунчер скачивает именно ту сборку, которая нужна выбранному серверу.</p></div></div>
<div class="dw-server-grid">
<?php if ($servers): foreach ($servers as $server):
    $status = (string) ($server['server']['status'] ?? 'development');
    $hasRelease = !empty($server['release']);
?>
<article class="dw-server-card">
<div class="dw-server-card-top">
<span class="dw-server-icon"><i class="fas <?= e((string) ($server['icon'] ?? 'fa-cubes')) ?>"></i></span>
<span class="dw-status-badge <?= $hasRelease ? 'is-online' : 'is-development' ?>">
<?= e($hasRelease ? 'Клиент готов' : ($statusLabels[$status] ?? 'Готовится')) ?>
</span>
</div>
<h3><?= e((string) $server['name']) ?></h3>
<p><?= e((string) ($server['tagline'] ?? '')) ?></p>
<div class="dw-server-meta">
<span><?= e((string) ($server['minecraft'] ?? '')) ?></span>
<span><?= e((string) ($server['loader'] ?? '')) ?></span>
<?php if ((int) ($server['mod_count'] ?? 0) > 0): ?><span><?= (int) $server['mod_count'] ?> модов</span><?php endif; ?>
<span><?= (int) ($server['ram_recommended'] ?? 8) ?> ГБ RAM</span>
</div>
<?php if ($hasRelease): ?>
<small>Клиент <?= e((string) $server['release']['version']) ?> · <?= number_format((int) $server['release']['total_size'] / 1024 / 1024, 1, ',', ' ') ?> МБ</small>
<?php else: ?>
<small>Клиент появится в лаунчере после публикации сборки</small>
<?php endif; ?>
</article>
<?php endforeach; else: ?>
<div class="dw-empty-state"><i class="fas fa-server"></i><h3>Серверы скоро появятся в каталоге</h3><p>Клиенты станут доступны в лаунчере после публикации сборок.</p></div>
<?php endif; ?>
</div>
<p class="dw-public-note" style="margin-top:1.25rem"><a href="/pages/servers.php">Подробнее о серверах →</a></p>
</section>

<section class="dw-public-section">
<div class="dw-section-heading"><div><span class="dw-section-kicker">Почему лаунчер</span><h2>Всё для входа на сервер</h2></div></div>
<div class="dw-public-grid dw-public-grid-3">
<article class="dw-content-card"><span class="dw-card-icon"><i class="fas fa-fingerprint"></i></span><h3>DeepWorld ID</h3><p>Вход тем же аккаунтом, что и на сайте. Пароль в лаунчере не хранится.</p></article>
<article class="dw-content-card"><span class="dw-card-icon"><i class="fas fa-server"></i></span><h3>Клиент сервера</h3><p>Для каждого сервера своя сборка: Java, Forge и моды ставятся автоматически.</p></article>
<article class="dw-content-card"><span class="dw-card-icon"><i class="fas fa-shield-halved"></i></span><h3>Проверка файлов</h3><p>Повреждённые файлы находятся по SHA-256 и скачиваются заново перед игрой.</p></article>
</div>
</section>

<section class="dw-public-section">
<div class="dw-section-heading"><div><span class="dw-section-kicker">Релизы лаунчера</span><h2>История версий</h2></div></div>
<div class="dw-version-list">
<?php if ($versions): foreach ($versions as $version): ?>
<article class="dw-version-card">
<div><h3>Версия <?= e($version['version']) ?></h3><span><?= e($version['type'] ?? '') ?> · <?= e($version['title'] ?? '') ?></span></div>
<time><?= e(date('d.m.Y', strtotime((string) $version['release_date']))) ?></time>
<p><?= nl2br(e((string) ($version['changelog'] ?? ''))) ?></p>
</article>
<?php endforeach; else: ?>
<div class="dw-empty-state"><i class="fas fa-code-branch"></i><h3>Desktop-релиз ещё не опубликован</h3><p>Пока можно запускать лаунчер из исходников для разработки. Публичный установщик появится здесь после релиза.</p></div>
<?php endif; ?>
</div>
</section>
</div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
