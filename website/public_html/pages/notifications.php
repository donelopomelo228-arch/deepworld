<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_auth();

$pageTitle = 'Уведомления — DeepWorld';
$pageDescription = 'Центр уведомлений аккаунта DeepWorld.';
$pageRobots = 'noindex,nofollow';

$typeFilter = trim((string)($_GET['type'] ?? ''));
if (!isset(notification_type_config()[$typeFilter])) {
    $typeFilter = '';
}
$unreadOnly = (string)($_GET['unread'] ?? '') === '1';
$notifications = notification_list_for_user((int)current_user_id(), 100, $unreadOnly, $typeFilter !== '' ? $typeFilter : null);
$unreadCount = notification_unread_count((int)current_user_id());

require_once app_path('includes/header.php');
?>
<main class="dw-account-page" data-notification-page>
    <div class="container">
        <section class="dw-account-hero">
            <div>
                <span class="dw-eyebrow"><i class="fas fa-bell"></i> Центр событий</span>
                <h1 class="dw-account-title">Уведомления</h1>
                <p class="dw-account-email">Ответы поддержки, новости, технические работы, покупки и события серверов.</p>
            </div>
            <div class="dw-public-actions">
                <button class="btn btn-primary" type="button" data-notification-mark-all <?= $unreadCount < 1 ? 'disabled' : '' ?>>
                    <i class="fas fa-check-double"></i> Прочитать все
                </button>
                <a class="btn btn-outline" href="/pages/dashboard.php">В кабинет</a>
            </div>
        </section>

        <?php if (!notifications_available()): ?>
            <div class="dw-alert dw-alert-warning">
                <i class="fas fa-database"></i>
                <div>Центр уведомлений ещё не установлен. Администратору нужно обновить структуру базы данных.</div>
            </div>
        <?php else: ?>
            <section class="dw-notification-toolbar">
                <div class="dw-notification-summary">
                    <strong data-notification-page-count><?= $unreadCount ?></strong>
                    <span>непрочитанных</span>
                </div>
                <form method="get" class="dw-notification-filters">
                    <label class="dw-field">
                        <span>Категория</span>
                        <select name="type">
                            <option value="">Все события</option>
                            <?php foreach (notification_type_config() as $key => $config): ?>
                                <option value="<?= e($key) ?>" <?= $typeFilter === $key ? 'selected' : '' ?>><?= e($config['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="dw-notification-unread-filter">
                        <input type="checkbox" name="unread" value="1" <?= $unreadOnly ? 'checked' : '' ?>>
                        <span>Только непрочитанные</span>
                    </label>
                    <button class="btn btn-outline" type="submit"><i class="fas fa-filter"></i> Применить</button>
                    <?php if ($typeFilter !== '' || $unreadOnly): ?><a class="btn btn-ghost" href="/pages/notifications.php">Сбросить</a><?php endif; ?>
                </form>
            </section>

            <section class="dw-notification-page-list" data-notification-page-list>
                <?php foreach ($notifications as $item): ?>
                    <article class="dw-notification-page-item <?= $item['is_read'] ? 'is-read' : 'is-unread' ?> is-<?= e($item['priority']) ?>" data-notification-id="<?= (int)$item['id'] ?>">
                        <span class="dw-notification-icon is-<?= e($item['type']) ?>"><i class="fas <?= e($item['icon']) ?>"></i></span>
                        <div class="dw-notification-copy">
                            <div class="dw-notification-meta">
                                <span><?= e($item['type_label']) ?></span>
                                <time datetime="<?= e($item['created_at']) ?>"><?= e(date('d.m.Y H:i', strtotime($item['created_at'] ?: 'now'))) ?></time>
                                <?php if (!$item['is_read']): ?><em>Новое</em><?php endif; ?>
                            </div>
                            <h2><?= e($item['title']) ?></h2>
                            <p><?= nl2br(e($item['message'])) ?></p>
                            <div class="dw-notification-actions">
                                <?php if ($item['url'] !== ''): ?><a class="btn btn-outline" href="<?= e($item['url']) ?>" data-notification-open>Открыть <i class="fas fa-arrow-right"></i></a><?php endif; ?>
                                <?php if (!$item['is_read']): ?><button class="btn btn-ghost" type="button" data-notification-read>Отметить прочитанным</button><?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
                <?php if (!$notifications): ?>
                    <div class="dw-empty-state dw-notification-empty">
                        <i class="fas fa-bell-slash"></i>
                        <h2>Здесь пока тихо</h2>
                        <p><?= $unreadOnly ? 'Непрочитанных уведомлений нет.' : 'Новые события проекта появятся в этом разделе.' ?></p>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
