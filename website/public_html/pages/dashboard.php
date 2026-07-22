<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_auth();

$userId = (int) current_user_id();
$user = user_find_by_id($userId);
if (!$user) {
    auth_logout(false);
    redirect('/api/login.php?reason=user_not_found');
}

$stats = [
    'total_logins' => 0,
    'sessions_count' => 1,
    'account_age' => 'Менее дня',
];
$activities = [];
try {
    if (db_table_exists('login_history')) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM login_history WHERE user_id=? AND success=1');
        $stmt->execute([$userId]);
        $stats['total_logins'] = (int) $stmt->fetchColumn();
    }
    if (db_table_exists('user_sessions')) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM user_sessions WHERE user_id=? AND expires_at>NOW()');
        $stmt->execute([$userId]);
        $stats['sessions_count'] = (int) $stmt->fetchColumn() + 1;
    }
    if (!empty($user['created_at'])) {
        $interval = (new DateTimeImmutable((string) $user['created_at']))->diff(new DateTimeImmutable());
        if ($interval->y > 0) $stats['account_age'] = $interval->y . ' г.';
        elseif ($interval->m > 0) $stats['account_age'] = $interval->m . ' мес.';
        elseif ($interval->d > 0) $stats['account_age'] = $interval->d . ' дн.';
    }
    if (db_table_exists('user_activity')) {
        $stmt = db()->prepare('SELECT activity_type,description,created_at FROM user_activity WHERE user_id=? ORDER BY created_at DESC LIMIT 10');
        $stmt->execute([$userId]);
        $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $exception) {
    error_log('Dashboard [' . request_id() . ']: ' . $exception->getMessage());
}

$avatarUrl = user_avatar_url((string) ($user['avatar'] ?? ''));
$role = (string) ($user['role'] ?? 'user');
$roleIcons = ['admin' => 'crown', 'moderator' => 'shield-halved', 'support' => 'headset', 'user' => 'user'];
$successMessage = (string) ($_SESSION['success_message'] ?? '');
$errorMessage = (string) ($_SESSION['error_message'] ?? '');
unset($_SESSION['success_message'], $_SESSION['error_message']);

$pageTitle = 'Личный кабинет — DeepWorld';
$pageDescription = 'Личный кабинет игрока DeepWorld.';
$pageRobots = 'noindex,nofollow';
require_once app_path('includes/header.php');
?>
<main class="dw-account-page">
<div class="container">
<section class="dw-account-hero"><div class="dw-account-identity"><div class="dw-account-avatar"><img src="<?= e($avatarUrl) ?>" alt="Аватар <?= e((string) $user['username']) ?>" onerror="this.src='/assets/default-avatar.png'"></div><div><span class="dw-eyebrow"><i class="fas fa-user-shield"></i> Личный кабинет</span><h1 class="dw-account-title">Добро пожаловать, <?= e((string) $user['username']) ?>!</h1><p class="dw-account-email"><?= e((string) $user['email']) ?></p><span class="dw-role-badge <?= $role === 'admin' ? 'is-admin' : '' ?>"><i class="fas fa-<?= e($roleIcons[$role] ?? 'user') ?>"></i> <?= e(user_role_label($role)) ?></span></div></div><a class="btn btn-outline" href="/pages/account_settings.php"><i class="fas fa-gear"></i> Настройки</a></section>

<section class="dw-account-section"><div class="dw-section-heading"><div><span class="dw-section-kicker">Навигация</span><h2>Быстрые действия</h2></div></div><div class="dw-action-grid">
<a href="/pages/account_settings.php" class="dw-action-card"><span class="dw-action-icon"><i class="fas fa-user-pen"></i></span><strong>Редактировать профиль</strong><small>Аватар, описание и безопасность</small></a>
<a href="/pages/game_profile.php" class="dw-action-card"><span class="dw-action-icon"><i class="fas fa-chart-line"></i></span><strong>Игровой профиль</strong><small>Статистика на модовых серверах</small></a>
<a href="/pages/notifications.php" class="dw-action-card"><span class="dw-action-icon"><i class="fas fa-bell"></i></span><strong>Уведомления</strong><small><?= notification_unread_count($userId) ?> непрочитанных событий</small></a>
<a href="/pages/launcher.php" class="dw-action-card"><span class="dw-action-icon"><i class="fas fa-download"></i></span><strong>Скачать лаунчер</strong><small>Установить клиент DeepWorld</small></a>
<a href="/pages/forum.php" class="dw-action-card"><span class="dw-action-icon"><i class="fas fa-comments"></i></span><strong>Форум</strong><small>Обсуждения и сообщество проекта</small></a>
<a href="/pages/donate.php" class="dw-action-card"><span class="dw-action-icon"><i class="fas fa-gem"></i></span><strong>Магазин проекта</strong><small>Поддержка сервера и игровые наборы</small></a>
<?php if ($role === 'admin'): ?><a href="/pages/admin.php" class="dw-action-card is-admin"><span class="dw-action-icon"><i class="fas fa-crown"></i></span><strong>Админ-панель</strong><small>Управление проектом</small></a><?php endif; ?>
</div></section>

<div class="dw-account-grid"><section class="dw-panel"><div class="dw-panel-heading"><h2><i class="fas fa-chart-column"></i> Статистика аккаунта</h2></div><div class="dw-stat-grid"><div class="dw-stat-card"><span class="dw-stat-icon"><i class="fas fa-right-to-bracket"></i></span><span class="dw-stat-value"><?= $stats['total_logins'] ?></span><span class="dw-stat-label">Всего входов</span></div><div class="dw-stat-card"><span class="dw-stat-icon"><i class="fas fa-calendar-days"></i></span><span class="dw-stat-value dw-stat-value-text"><?= e($stats['account_age']) ?></span><span class="dw-stat-label">Возраст аккаунта</span></div><div class="dw-stat-card"><span class="dw-stat-icon"><i class="fas fa-laptop"></i></span><span class="dw-stat-value"><?= $stats['sessions_count'] ?></span><span class="dw-stat-label">Активные сессии</span></div></div></section>
<section class="dw-panel"><div class="dw-panel-heading"><h2><i class="fas fa-clock-rotate-left"></i> Последняя активность</h2></div><div class="dw-activity-list"><?php if ($activities): foreach ($activities as $activity): ?><article class="dw-activity-item"><span class="dw-activity-dot"></span><div><strong><?= e((string) ($activity['description'] ?? 'Событие аккаунта')) ?></strong><time datetime="<?= e((string) $activity['created_at']) ?>"><?= e(date('d.m.Y H:i', strtotime((string) $activity['created_at']))) ?></time></div></article><?php endforeach; else: ?><div class="dw-empty-state"><i class="fas fa-wind"></i><p>Активность пока отсутствует.</p></div><?php endif; ?></div></section></div>
</div></main>
<?php if ($successMessage): ?><script>document.addEventListener('DOMContentLoaded',()=>showNotification(<?= json_encode($successMessage, JSON_UNESCAPED_UNICODE) ?>,'success'));</script><?php endif; ?>
<?php if ($errorMessage): ?><script>document.addEventListener('DOMContentLoaded',()=>showNotification(<?= json_encode($errorMessage, JSON_UNESCAPED_UNICODE) ?>,'error'));</script><?php endif; ?>
<?php require_once app_path('includes/footer.php'); ?>
