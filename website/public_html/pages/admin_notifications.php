<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_admin();

$pageTitle = 'Уведомления — администрирование DeepWorld';
$pageDescription = 'Создание системных уведомлений DeepWorld.';
$pageRobots = 'noindex,nofollow';
$message = '';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf_or_fail();
    $action = trim((string)($_POST['action'] ?? 'create'));
    try {
        if (!notifications_available()) {
            throw new RuntimeException('Сначала обновите структуру базы данных.');
        }

        if ($action === 'delete') {
            $id = max(0, (int)($_POST['id'] ?? 0));
            if ($id < 1) throw new RuntimeException('Уведомление не выбрано.');
            db()->prepare('DELETE FROM notifications WHERE id=?')->execute([$id]);
            $message = 'Уведомление удалено.';
        } else {
            $audience = (string)($_POST['audience'] ?? 'all');
            $username = trim((string)($_POST['username'] ?? ''));
            $type = (string)($_POST['type'] ?? 'system');
            $title = trim((string)($_POST['title'] ?? ''));
            $body = trim((string)($_POST['message'] ?? ''));
            $url = trim((string)($_POST['url'] ?? ''));
            $priority = (string)($_POST['priority'] ?? 'normal');
            $expiresInput = trim((string)($_POST['expires_at'] ?? ''));
            $expiresAt = $expiresInput !== '' ? date('Y-m-d H:i:s', strtotime($expiresInput)) : null;

            if (mb_strlen($title) < 3) throw new RuntimeException('Введите заголовок уведомления.');
            if (mb_strlen($body) < 3) throw new RuntimeException('Введите текст уведомления.');

            $userId = null;
            if ($audience === 'user') {
                if ($username === '') throw new RuntimeException('Укажите ник игрока.');
                $stmt = db()->prepare('SELECT id FROM users WHERE username=? LIMIT 1');
                $stmt->execute([$username]);
                $userId = (int)$stmt->fetchColumn();
                if ($userId < 1) throw new RuntimeException('Игрок с таким ником не найден.');
            }

            $id = notification_create(
                $userId,
                $type,
                $title,
                $body,
                $url,
                '',
                $priority,
                $expiresAt,
                null,
                current_user_id()
            );
            if ($id < 1) throw new RuntimeException('Не удалось создать уведомление.');
            $message = $userId ? 'Персональное уведомление отправлено.' : 'Общее уведомление опубликовано.';
        }
    } catch (Throwable $e) {
        $error = $e instanceof RuntimeException ? $e->getMessage() : 'Не удалось выполнить действие.';
        error_log('Admin notifications: ' . $e->getMessage());
    }
}

$rows = [];
if (notifications_available()) {
    try {
        $rows = db()->query('SELECT n.*,u.username,creator.username AS creator_name FROM notifications n LEFT JOIN users u ON u.id=n.user_id LEFT JOIN users creator ON creator.id=n.created_by ORDER BY n.id DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $error = 'Не удалось загрузить уведомления.';
        error_log('Admin notifications list: ' . $e->getMessage());
    }
}

require_once app_path('includes/header.php');
?>
<main class="dw-account-page">
    <div class="container">
        <section class="dw-account-hero">
            <div>
                <span class="dw-eyebrow"><i class="fas fa-bullhorn"></i> Администрирование</span>
                <h1 class="dw-account-title">Центр уведомлений</h1>
                <p class="dw-account-email">Объявления, технические работы, события серверов и персональные сообщения игрокам.</p>
            </div>
            <a class="btn btn-outline" href="/pages/admin.php">К панели</a>
        </section>

        <?php if ($message): ?><div class="dw-alert dw-alert-success"><i class="fas fa-circle-check"></i><div><?= e($message) ?></div></div><?php endif; ?>
        <?php if ($error): ?><div class="dw-alert dw-alert-error"><i class="fas fa-circle-exclamation"></i><div><?= e($error) ?><?php if (!notifications_available()): ?><br><a href="/pages/admin_database.php">Обновить базу данных</a><?php endif; ?></div></div><?php endif; ?>

        <?php if (notifications_available()): ?>
        <section class="dw-settings-card">
            <div class="dw-section-heading"><div><h2>Новое уведомление</h2><p>Общее объявление увидят все авторизованные игроки.</p></div></div>
            <form method="post" data-loading-form>
                <?= csrf_field() ?><input type="hidden" name="action" value="create">
                <div class="dw-form-grid">
                    <label class="dw-field"><span>Получатели</span><select name="audience" data-notification-audience><option value="all">Все игроки</option><option value="user">Один игрок</option></select></label>
                    <label class="dw-field" data-notification-username hidden><span>Ник игрока</span><input name="username" maxlength="32" placeholder="Username"></label>
                    <label class="dw-field"><span>Категория</span><select name="type"><?php foreach (notification_type_config() as $key => $config): ?><option value="<?= e($key) ?>"><?= e($config['label']) ?></option><?php endforeach; ?></select></label>
                    <label class="dw-field"><span>Важность</span><select name="priority"><?php foreach (notification_priority_labels() as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
                </div>
                <label class="dw-field" style="margin-top:18px"><span>Заголовок</span><input name="title" maxlength="180" required placeholder="Например: Технические работы на сервере"></label>
                <label class="dw-field" style="margin-top:18px"><span>Сообщение</span><textarea name="message" rows="5" maxlength="5000" required placeholder="Что произошло и что нужно знать игроку"></textarea></label>
                <div class="dw-form-grid" style="margin-top:18px">
                    <label class="dw-field"><span>Ссылка внутри сайта</span><input name="url" maxlength="500" placeholder="/pages/monitoring.php"></label>
                    <label class="dw-field"><span>Скрыть после</span><input type="datetime-local" name="expires_at"></label>
                </div>
                <div class="dw-public-actions" style="justify-content:flex-start"><button class="btn btn-primary" type="submit"><i class="fas fa-paper-plane"></i> Опубликовать</button></div>
            </form>
        </section>

        <section class="dw-panel" style="margin-top:22px">
            <div class="dw-panel-heading"><h2>Последние уведомления</h2><span><?= count($rows) ?> записей</span></div>
            <div style="overflow:auto"><table style="width:100%"><thead><tr><th>Событие</th><th>Получатель</th><th>Тип</th><th>Дата</th><th></th></tr></thead><tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><strong><?= e($row['title']) ?></strong><br><small><?= e(mb_strimwidth((string)$row['message'], 0, 100, '…')) ?></small></td>
                    <td><?= e($row['username'] ?? 'Все игроки') ?></td>
                    <td><span class="dw-status-badge is-<?= e(($row['priority'] ?? 'normal') === 'urgent' ? 'offline' : (($row['priority'] ?? '') === 'high' ? 'maintenance' : 'online')) ?>"><?= e(notification_type_config()[$row['type']]['label'] ?? $row['type']) ?></span></td>
                    <td><?= e(date('d.m.Y H:i', strtotime($row['created_at'] ?? 'now'))) ?></td>
                    <td><form method="post" onsubmit="return confirm('Удалить уведомление?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="btn btn-ghost" type="submit"><i class="fas fa-trash"></i></button></form></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="5">Уведомлений пока нет.</td></tr><?php endif; ?>
            </tbody></table></div>
        </section>
        <?php endif; ?>
    </div>
</main>
<script>
document.addEventListener('DOMContentLoaded',()=>{const a=document.querySelector('[data-notification-audience]'),u=document.querySelector('[data-notification-username]');const sync=()=>{if(u)u.hidden=a?.value!=='user'};a?.addEventListener('change',sync);sync();});
</script>
<?php require_once app_path('includes/footer.php'); ?>
