<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/bootstrap.php';
require_auth_api();
require_post();
verify_csrf_or_fail();

$data = request_data();
$userId = (int) current_user_id();
$sessionId = (int) ($data['session_id'] ?? 0);
$terminateAll = !empty($data['terminate_all']);
if (!db_table_exists('user_sessions')) json_success([], 'Других активных сессий нет.');
$currentHash = !empty($_COOKIE['remember_token']) ? hash_token((string) $_COOKIE['remember_token']) : '';

try {
    if ($terminateAll) {
        if ($currentHash !== '') {
            $stmt = db()->prepare('DELETE FROM user_sessions WHERE user_id=? AND session_token<>?');
            $stmt->execute([$userId, $currentHash]);
        } else {
            $stmt = db()->prepare('DELETE FROM user_sessions WHERE user_id=?');
            $stmt->execute([$userId]);
        }
        user_log_activity($userId, 'sessions_terminated', 'Завершены сессии на других устройствах');
        json_success(['terminated' => $stmt->rowCount()], 'Сессии на других устройствах завершены.');
    }

    if ($sessionId < 1) json_error('Некорректная сессия.', 422);
    $stmt = db()->prepare('SELECT session_token FROM user_sessions WHERE id=? AND user_id=? LIMIT 1');
    $stmt->execute([$sessionId, $userId]);
    $hash = (string) ($stmt->fetchColumn() ?: '');
    if ($hash === '') json_error('Сессия не найдена.', 404);
    if ($currentHash !== '' && hash_equals($currentHash, $hash)) json_error('Текущую сессию нельзя завершить из этого раздела.', 422);
    db()->prepare('DELETE FROM user_sessions WHERE id=? AND user_id=?')->execute([$sessionId, $userId]);
    user_log_activity($userId, 'session_terminated', 'Завершена отдельная постоянная сессия');
    json_success([], 'Сессия завершена.');
} catch (Throwable $exception) {
    error_log('Terminate session [' . request_id() . ']: ' . $exception->getMessage());
    json_error('Не удалось завершить сессию.', 500);
}
