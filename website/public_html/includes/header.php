<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if (!defined('DEEPWORLD_LAYOUT_STARTED')) {
    define('DEEPWORLD_LAYOUT_STARTED', true);

    $pageTitle = $pageTitle ?? 'DeepWorld';
    $pageDescription = $pageDescription ?? 'DeepWorld — Minecraft-проект с собственной игровой вселенной.';
    $pageRobots = $pageRobots ?? 'index,follow';
    $canonicalPath = $uri === '/index.php' ? '/' : $uri;
    if ($uri === '/pages/news.php' && filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)) {
        $canonicalPath .= '?id=' . (int)$_GET['id'];
    }
    if ($uri === '/pages/server.php' && preg_match('/^[a-z0-9-]+$/', (string)($_GET['slug'] ?? ''))) {
        $canonicalPath = '/servers/' . rawurlencode((string)$_GET['slug']);
    }
    $canonicalUrl = APP_URL . $canonicalPath;
    ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#060a0f">
    <meta name="color-scheme" content="dark">
    <meta name="robots" content="<?= e($pageRobots) ?>">
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDescription) ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= e($canonicalUrl) ?>">
    <meta property="og:image" content="<?= e(APP_URL . '/assets/og-cover.jpg') ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Syne:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/vendor/fontawesome/css/all.min.css?v=1">
    <link rel="stylesheet" href="/style.css?v=12">
    <link rel="stylesheet" href="/assets/css/ui.css?v=71">
    <link rel="icon" href="/assets/favicon-clean.ico?v=1">
</head>
<body data-page="<?= e(basename($uri, '.php')) ?>">
<?php
}

$isAuthorized = is_authenticated();
$notificationUnread = $isAuthorized ? notification_unread_count((int)current_user_id()) : 0;
$username = (string) ($_SESSION['username'] ?? 'Игрок');
$role = (string) ($_SESSION['role'] ?? 'user');
$avatar = trim((string) ($_SESSION['avatar'] ?? ''));
if ($avatar === '') {
    $avatarUrl = '/assets/default-avatar.png';
} elseif (preg_match('~^https?://~i', $avatar)) {
    $avatarUrl = $avatar;
} elseif (str_starts_with($avatar, '/')) {
    $avatarUrl = $avatar;
} else {
    $avatarUrl = '/uploads/avatars/' . basename($avatar);
}

$isActive = static function (string ...$paths) use ($uri): string {
    return in_array($uri, $paths, true) ? 'active' : '';
};
?>
<div id="loading" class="loading" aria-hidden="true">
    <div class="loading-content">
        <div class="loading-logo" aria-label="Загрузка">
            <div class="loading-dot"></div><div class="loading-dot"></div><div class="loading-dot"></div>
        </div>
    </div>
</div>

<button id="scrollTop" class="scroll-top-btn" type="button" aria-label="Наверх">
    <i class="fas fa-chevron-up"></i>
</button>

<header class="site-header" id="siteHeader">
    <div class="container header-inner">
        <a href="/index.php" class="logo dw-logo" aria-label="DeepWorld — главная">
            <span class="logo-icon"><img src="/assets/logo-clean.png?v=1" alt="" width="48" height="48"></span>
            <span class="logo-text">
                <strong>DeepWorld</strong>
                <small class="tagline">Модовые миры Minecraft</small>
            </span>
        </a>

        <nav class="main-nav" id="mainNavigation" aria-label="Основная навигация">
            <ul>
                <li><a href="/index.php" class="<?= $isActive('/', '/index.php') ?>">Главная</a></li>
                <li><a href="/pages/about.php" class="<?= $isActive('/pages/about.php') ?>">О проекте</a></li>
                <li><a href="/pages/servers.php" class="<?= ($uri === '/pages/servers.php' || $uri === '/pages/server.php' || $uri === '/pages/monitoring.php' || str_starts_with($uri, '/servers/')) ? 'active' : '' ?>">Серверы</a></li>
                <li><a href="/pages/news.php" class="<?= $isActive('/pages/news.php') ?>">Новости</a></li>
                <li><a href="/pages/forum.php" class="<?= $isActive('/pages/forum.php') ?>">Форум</a></li>
                <li><a href="/pages/donate.php" class="<?= $isActive('/pages/donate.php') ?>">Магазин</a></li>
            </ul>
        </nav>

        <div class="dw-header-actions">
            <div class="dw-live-menu" data-site-monitor>
                <button class="dw-live-toggle" type="button" aria-label="Статус серверов" aria-expanded="false" data-site-monitor-toggle>
                    <span class="dw-live-dot" data-site-monitor-dot aria-hidden="true"></span>
                    <span class="dw-live-copy">
                        <strong data-site-monitor-label>Серверы</strong>
                        <small><span data-site-monitor-total>0</span> онлайн</small>
                    </span>
                    <i class="fas fa-chevron-down dw-live-chevron" aria-hidden="true"></i>
                </button>
                <section class="dw-live-dropdown" data-site-monitor-dropdown aria-hidden="true">
                    <header>
                        <div>
                            <strong>Серверы</strong>
                            <span>Обновлено <time data-site-monitor-updated>—</time></span>
                        </div>
                    </header>
                    <div class="dw-live-dropdown-list" data-site-monitor-list>
                        <div class="dw-live-loading"><i class="fas fa-spinner fa-spin"></i> Загрузка…</div>
                    </div>
                    <footer>
                        <a href="/pages/monitoring.php">Полный мониторинг <i class="fas fa-arrow-right"></i></a>
                    </footer>
                </section>
            </div>
            <?php if ($isAuthorized): ?>
                <div class="dw-notification-menu" data-notification-menu>
                    <button class="dw-notification-toggle" type="button" aria-label="Уведомления" aria-expanded="false" data-notification-toggle>
                        <i class="fas fa-bell"></i>
                        <span class="dw-notification-badge" data-notification-badge <?= $notificationUnread < 1 ? 'hidden' : '' ?>><?= min(99, $notificationUnread) ?></span>
                    </button>
                    <section class="dw-notification-dropdown" data-notification-dropdown aria-hidden="true">
                        <header><div><strong>Уведомления</strong><span data-notification-dropdown-summary><?= $notificationUnread ?> непрочитанных</span></div><button type="button" data-notification-mark-all title="Прочитать все"><i class="fas fa-check-double"></i></button></header>
                        <div class="dw-notification-dropdown-list" data-notification-dropdown-list><div class="dw-notification-loading"><i class="fas fa-spinner fa-spin"></i> Загружаем события…</div></div>
                        <footer><a href="/pages/notifications.php">Открыть центр уведомлений <i class="fas fa-arrow-right"></i></a></footer>
                    </section>
                </div>
                <div class="user-dropdown">
                    <button type="button" class="btn btn-account" aria-expanded="false">
                        <img src="<?= e($avatarUrl) ?>" alt="" class="avatar">
                        <span class="user-name"><?= e($username) ?></span>
                        <i class="fas fa-chevron-down dw-account-chevron"></i>
                    </button>
                    <ul class="user-dropdown-menu">
                        <li><a href="/pages/dashboard.php"><i class="fas fa-id-card"></i> Профиль</a></li>
                        <li><a href="/pages/account_settings.php"><i class="fas fa-gear"></i> Настройки</a></li>
                        <?php if (function_exists('user_role_is_staff') ? user_role_is_staff($role) : in_array($role, ['support','moderator','admin'], true)): ?>
                            <li class="divider"></li>
                            <li><a href="/pages/admin_support.php"><i class="fas fa-headset"></i> Поддержка</a></li>
                        <?php endif; ?>
                        <?php if ($role === 'admin'): ?>
                            <li><a href="/pages/admin.php"><i class="fas fa-crown"></i> Админ-панель</a></li>
                        <?php endif; ?>
                        <li class="divider"></li>
                        <li><form class="dw-dropdown-form" method="post" action="/api/logout.php"><?= csrf_field() ?><button type="submit"><i class="fas fa-right-from-bracket"></i> Выйти</button></form></li>
                    </ul>
                </div>
            <?php else: ?>
                <div class="dw-auth-actions">
                    <a href="/api/login.php" class="btn btn-outline">Войти</a>
                    <a href="/api/register.php" class="btn btn-primary">Регистрация</a>
                </div>
            <?php endif; ?>
        </div>

        <button class="dw-menu-toggle" type="button" aria-label="Открыть меню" aria-expanded="false" aria-controls="mainNavigation">
            <span></span><span></span><span></span>
        </button>
    </div>
</header>
<div class="dw-menu-backdrop" aria-hidden="true"></div>
