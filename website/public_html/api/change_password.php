<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_auth_api();
require_post();
verify_csrf_or_fail();

$data = request_data();
$userId = (int) current_user_id();
$current = (string) ($data['current_password'] ?? '');
$new = (string) ($data['new_password'] ?? '');
$confirm = (string) ($data['confirm_password'] ?? '');

if ($current === '' || $new === '' || $confirm === '') json_error('Заполните все поля.', 422);
if (strlen($new) < 8 || strlen($new) > 72) json_error('Новый пароль должен содержать от 8 до 72 символов.', 422);
if (!preg_match('/[A-Za-zА-Яа-я]/u', $new) || !preg_match('/\d/', $new)) json_error('Добавьте в пароль буквы и цифры.', 422);
if ($new !== $confirm) json_error('Пароли не совпадают.', 422);
if (hash_equals($current, $new)) json_error('Новый пароль должен отличаться от текущего.', 422);

try {
    $stmt = db()->prepare('SELECT password_hash FROM users WHERE id=? LIMIT 1');
    $stmt->execute([$userId]);
    $hash = $stmt->fetchColumn();
    if (!is_string($hash) || !password_verify($current, $hash)) json_error('Текущий пароль указан неверно.', 422);

    db()->beginTransaction();
    db()->prepare('UPDATE users SET password_hash=?,reset_token=NULL,reset_token_expires=NULL,updated_at=NOW() WHERE id=?')
        ->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
    $revoked = user_revoke_auth_sessions($userId);
    db()->commit();

    delete_remember_cookie();
    session_regenerate_id(true);
    $_SESSION['_csrf_token'] = random_token(32);
    user_log_activity(
        $userId,
        'security',
        sprintf(
            'Изменён пароль; отозваны сессии: браузер %d, лаунчер %d, игра %d',
            $revoked['browser'],
            $revoked['launcher'],
            $revoked['game']
        )
    );
    try {
        notification_user($userId, 'security', 'Пароль аккаунта изменён', 'Пароль изменён ' . date('d.m.Y в H:i') . ' с IP ' . client_ip() . '.', '/pages/account_settings.php#settings-security', 'fa-shield-halved', 'high', null, 'password-change-' . $userId . '-' . time());
    } catch (Throwable $notificationError) {
        error_log('Password notification [' . request_id() . ']: ' . $notificationError->getMessage());
    }
    json_success(['csrf_token' => csrf_token()], 'Пароль изменён. Постоянные, launcher- и игровые сессии завершены.');
} catch (Throwable $exception) {
    if (db()->inTransaction()) db()->rollBack();
    error_log('Password change [' . request_id() . ']: ' . $exception->getMessage());
    json_error('Не удалось изменить пароль. Попробуйте позже.', 500);
}
