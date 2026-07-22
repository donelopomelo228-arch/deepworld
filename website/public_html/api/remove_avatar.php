<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/forum.php');

require_auth();
require_post();
verify_csrf_or_fail();

try {
    $userId = (int) current_user_id();
    $stmt = db()->prepare('SELECT avatar FROM users WHERE id=?');
    $stmt->execute([$userId]);
    $oldAvatar = (string) ($stmt->fetchColumn() ?: '');

    db()->prepare('UPDATE users SET avatar=NULL WHERE id=?')->execute([$userId]);
    $_SESSION['avatar'] = '';

    if ($oldAvatar !== ''
        && str_starts_with($oldAvatar, '/uploads/avatars/')
        && basename($oldAvatar) !== 'default-avatar.png') {
        @unlink(app_path(ltrim($oldAvatar, '/')));
    }

    user_log_activity($userId, 'avatar_remove', 'Восстановлен стандартный аватар');
    if (forum_account_link($userId) !== null) {
        forum_record_sync_job('avatar_updated', ['avatar_url' => APP_URL . '/assets/default-avatar.png'], $userId);
    }

    json_success(['avatar_url' => '/assets/default-avatar.png'], 'Стандартный аватар восстановлен.');
} catch (Throwable $exception) {
    error_log('Avatar remove [' . request_id() . ']: ' . $exception->getMessage());
    json_error('Не удалось сбросить аватар.', 500);
}
