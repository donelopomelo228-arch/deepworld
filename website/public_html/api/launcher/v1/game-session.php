<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/config/bootstrap.php';

require_post();
$user = launcher_require_access_user();
$data = request_json();
$slug = strtolower(trim((string) ($data['slug'] ?? '')));
$deviceId = trim((string) ($data['device_id'] ?? $user['device_id'] ?? ''));

if (!preg_match('/^[a-z0-9-]{2,100}$/', $slug)) {
    json_error('Некорректный сервер.', 422, ['code' => 'invalid_server']);
}
if (!hash_equals((string) ($user['device_id'] ?? ''), $deviceId)) {
    json_error('Сессия принадлежит другому устройству.', 403, ['code' => 'device_mismatch']);
}
$gameSessionReady = db_table_exists('launcher_game_sessions')
    && db_column_exists('launcher_game_sessions', 'connection_uuid')
    && db_column_exists('launcher_game_sessions', 'validation_count')
    && db_column_exists('launcher_game_sessions', 'last_validated_at')
    && db_column_exists('launcher_game_sessions', 'revoked_at');
if (!$gameSessionReady) {
    json_error('База игровых сессий не обновлена.', 503, ['code' => 'database_not_ready']);
}

$stmt = db()->prepare('SELECT id,name,slug,bridge_enabled,bridge_token,status FROM servers WHERE slug=? LIMIT 1');
$stmt->execute([$slug]);
$server = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$server) {
    json_error('Сервер не найден.', 404, ['code' => 'server_not_found']);
}
if (empty($server['bridge_enabled']) || trim((string) ($server['bridge_token'] ?? '')) === '') {
    json_error('Авторизация на этом сервере пока не включена.', 409, ['code' => 'bridge_disabled']);
}

// One launcher process receives one random game token. It can be reused by the
// same game process for reconnects, but is bound to user, device and server.
$plainToken = random_token(48);
$ttlSeconds = 12 * 60 * 60;
$expiresAt = time() + $ttlSeconds;
$pdo = db();
$pdo->beginTransaction();
try {
    // Invalidate an older process token created by the same launcher device.
    $pdo->prepare(
        'UPDATE launcher_game_sessions
         SET revoked_at=NOW()
         WHERE user_id=? AND server_id=? AND device_id=? AND revoked_at IS NULL AND expires_at>NOW()'
    )->execute([(int) $user['id'], (int) $server['id'], $deviceId]);

    // Keep a small audit window while removing stale rows.
    $pdo->prepare(
        'DELETE FROM launcher_game_sessions
         WHERE expires_at<DATE_SUB(NOW(), INTERVAL 7 DAY)
            OR (revoked_at IS NOT NULL AND revoked_at<DATE_SUB(NOW(), INTERVAL 7 DAY))'
    )->execute();

    $pdo->prepare(
        'INSERT INTO launcher_game_sessions(
            user_id,server_id,token_hash,device_id,username,expires_at,
            connection_uuid,validation_count,last_validated_at,revoked_at,used_at,created_at
         ) VALUES(?,?,?,?,?,?,NULL,0,NULL,NULL,NULL,NOW())'
    )->execute([
        (int) $user['id'],
        (int) $server['id'],
        hash_token($plainToken),
        $deviceId,
        (string) $user['username'],
        date('Y-m-d H:i:s', $expiresAt),
    ]);
    $sessionId = (int) $pdo->lastInsertId();
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Game session issue [' . request_id() . ']: ' . $exception->getMessage());
    json_error('Не удалось подготовить игровую сессию.', 500, [
        'code' => 'game_session_issue_failed',
        'request_id' => request_id(),
    ]);
}

json_success([
    'session_id' => $sessionId,
    'session_token' => $plainToken,
    'expires_in' => $ttlSeconds,
    'expires_at' => gmdate(DATE_ATOM, $expiresAt),
    'username' => (string) $user['username'],
    'uuid' => launcher_player_uuid($user),
    'server' => [
        'slug' => (string) $server['slug'],
        'name' => (string) $server['name'],
    ],
], 'Игровая сессия подготовлена.');
