<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_admin();

$pageTitle = 'Админ-панель — DeepWorld';
$pageRobots = 'noindex,nofollow';
$stats = ['users' => 0, 'active' => 0, 'week' => 0, 'logins' => 0, 'servers' => 0, 'news' => 0, 'tickets' => 0];
$recentUsers = [];
$recentLogins = [];

try {
    if (db_table_exists('users')) {
        $stats['users'] = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $stats['active'] = db_column_exists('users', 'is_active')
            ? (int) db()->query('SELECT COUNT(*) FROM users WHERE is_active=1')->fetchColumn()
            : $stats['users'];
        $stats['week'] = db_column_exists('users', 'created_at')
            ? (int) db()->query('SELECT COUNT(*) FROM users WHERE created_at>=DATE_SUB(NOW(),INTERVAL 7 DAY)')->fetchColumn()
            : 0;
        $recentUsers = db()->query('SELECT id,username,role,created_at FROM users ORDER BY id DESC LIMIT 6')->fetchAll(PDO::FETCH_ASSOC);
    }
    if (db_table_exists('login_history')) {
        $stats['logins'] = (int) db()->query('SELECT COUNT(*) FROM login_history')->fetchColumn();
        $recentLogins = db()->query(
            'SELECT lh.success,lh.login_time,lh.failure_reason,u.username
             FROM login_history lh LEFT JOIN users u ON u.id=lh.user_id
             ORDER BY lh.id DESC LIMIT 8'
        )->fetchAll(PDO::FETCH_ASSOC);
    }
    if (db_table_exists('servers')) $stats['servers'] = (int) db()->query('SELECT COUNT(*) FROM servers')->fetchColumn();
    if (db_table_exists('news')) $stats['news'] = (int) db()->query('SELECT COUNT(*) FROM news')->fetchColumn();
    if (db_table_exists('support_tickets')) {
        $stats['tickets'] = (int) db()->query("SELECT COUNT(*) FROM support_tickets WHERE status IN ('open','in_progress')")->fetchColumn();
    }
} catch (Throwable $exception) {
    error_log('Admin dashboard [' . request_id() . ']: ' . $exception->getMessage());
}

$sections = [
    ['/pages/admin_users.php', 'fa-users-gear', 'Пользователи', 'Роли, статус и поиск аккаунтов'],
    ['/pages/admin_news.php', 'fa-newspaper', 'Новости', 'Создание и публикация материалов'],
    ['/pages/admin_notifications.php', 'fa-bullhorn', 'Уведомления', 'Объявления и персональные события'],
    ['/pages/admin_servers.php', 'fa-server', 'Серверы', 'Модпаки, адреса и мониторинг'],
    ['/pages/admin_bridge.php', 'fa-link', 'DeepWorld Bridge', 'Команды, игроки и связь с серверами'],
    ['/pages/admin_support.php', 'fa-headset', 'Обращения', 'Ответы игрокам и статусы заявок'],
    ['/pages/admin_donations.php', 'fa-gem', 'Магазин', 'Заказы привилегий и оплат'],
    ['/pages/admin_promos.php', 'fa-ticket', 'Промокоды', 'Скидки для магазина и партнёров'],
    ['/pages/admin_punishments.php', 'fa-gavel', 'Наказания', 'Баны, муты и публичная проверка'],
    ['/pages/admin_launcher.php', 'fa-download', 'Лаунчер', 'Файлы и история версий'],
    ['/pages/admin_forum.php', 'fa-comments', 'Форум / IPB', 'REST API, OAuth и webhooks'],
    ['/pages/admin_telegram.php', 'fa-paper-plane', 'Telegram-бот', 'Webhook и диагностика доставки'],
    ['/pages/admin_logs.php', 'fa-list-check', 'Журнал действий', 'Активность и системные события'],
    ['/pages/admin_database.php', 'fa-database', 'База данных', 'Проверка таблиц и обновление схемы'],
    ['/pages/admin_system.php', 'fa-stethoscope', 'Состояние системы', 'Окружение, каталоги и обслуживание'],
];

require_once app_path('includes/header.php');
?>
<main class="dw-account-page">
    <div class="container">
        <section class="dw-account-hero">
            <div>
                <span class="dw-eyebrow"><i class="fas fa-crown"></i> Администрирование</span>
                <h1 class="dw-account-title">Панель управления</h1>
                <p class="dw-account-email">Состояние проекта и быстрый доступ к служебным разделам.</p>
            </div>
            <a class="btn btn-outline" href="/index.php"><i class="fas fa-arrow-up-right-from-square"></i> Открыть сайт</a>
        </section>

        <section class="dw-account-section">
            <div class="dw-stat-grid">
                <?php foreach ([
                    ['fa-users', 'Пользователи', $stats['users']],
                    ['fa-user-check', 'Активные', $stats['active']],
                    ['fa-user-plus', 'За 7 дней', $stats['week']],
                    ['fa-right-to-bracket', 'Входы', $stats['logins']],
                    ['fa-server', 'Серверы', $stats['servers']],
                    ['fa-newspaper', 'Новости', $stats['news']],
                    ['fa-headset', 'Обращения', $stats['tickets']],
                ] as $item): ?>
                    <div class="dw-stat-card">
                        <span class="dw-stat-icon"><i class="fas <?= e($item[0]) ?>"></i></span>
                        <span class="dw-stat-value"><?= (int) $item[2] ?></span>
                        <span class="dw-stat-label"><?= e($item[1]) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <div class="dw-action-grid" style="margin:24px 0">
            <?php foreach ($sections as [$href, $icon, $title, $description]): ?>
                <a class="dw-action-card" href="<?= e($href) ?>">
                    <span class="dw-action-icon"><i class="fas <?= e($icon) ?>"></i></span>
                    <strong><?= e($title) ?></strong>
                    <small><?= e($description) ?></small>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="dw-account-grid">
            <section class="dw-panel">
                <div class="dw-panel-heading"><h2>Последние регистрации</h2></div>
                <div class="dw-activity-list">
                    <?php if ($recentUsers): ?>
                        <?php foreach ($recentUsers as $user): ?>
                            <article class="dw-activity-item">
                                <span class="dw-activity-dot"></span>
                                <div>
                                    <strong><?= e($user['username'] ?? 'Игрок') ?> · <?= e(user_role_label((string) ($user['role'] ?? 'user'))) ?></strong>
                                    <time><?= !empty($user['created_at']) ? e(date('d.m.Y H:i', strtotime((string) $user['created_at']))) : 'Дата не указана' ?></time>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php else: ?><div class="dw-empty-state"><p>Нет данных.</p></div><?php endif; ?>
                </div>
            </section>

            <section class="dw-panel">
                <div class="dw-panel-heading"><h2>Последние входы</h2></div>
                <div class="dw-activity-list">
                    <?php if ($recentLogins): ?>
                        <?php foreach ($recentLogins as $login): ?>
                            <article class="dw-activity-item">
                                <span class="dw-activity-dot"></span>
                                <div>
                                    <strong><?= e($login['username'] ?? 'Неизвестный пользователь') ?> · <?= !empty($login['success']) ? 'Успешно' : 'Ошибка' ?></strong>
                                    <time><?= e($login['login_time'] ?? '') ?></time>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php else: ?><div class="dw-empty-state"><p>Журнал входов пуст.</p></div><?php endif; ?>
                </div>
            </section>
        </div>
    </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
