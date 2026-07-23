<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/config/bootstrap.php';
require_once app_path('includes/bridge.php');

require_post();
if (!db_table_exists('launcher_game_sessions')
    || !db_column_exists('launcher_game_sessions', 'connection_uuid')
    || !db_column_exists('launcher_game_sessions', 'validation_count')
    || !db_column_exists('launcher_game_sessions', 'last_validated_at')
    || !db_column_exists('launcher_game_sessions', 'revoked_at')) {
    json_error('База игровых сессий не обновлена.', 503, [
        'valid' => false,
        'code' => 'database_not_ready',
    ]);
}
$data = request_json();
$server = deepworld_bridge_authenticate($data);
$serverId = (int) $server['id'];

$limit = rate_limit_consume('launcher.game.validate.server', (string) $serverId, 300, 60, 60);
if (!$limit['allowed']) {
    json_error('Слишком много запросов проверки сессии.', 429, [
        'valid' => false,
        'code' => 'rate_limited',
        'retry_after' => $limit['retry_after'],
    ]);
}

$token = trim((string) ($data['session_token'] ?? ''));
$expectedUsername = mb_substr(trim((string) ($data['expected_username'] ?? '')), 0, 32);
$connectionUuid = strtolower(trim((string) ($data['connection_uuid'] ?? '')));
$instanceId = mb_substr(trim((string) ($data['instance_id'] ?? '')), 0, 100);
$bridgeVersion = mb_substr(trim((string) ($data['bridge_version'] ?? '')), 0, 50);

if (!preg_match('/^[A-Za-z0-9_-]{40,200}$/', $token)) {
    json_error('Некорректная игровая сессия.', 401, ['valid' => false, 'code' => 'invalid_session']);
}
if ($expectedUsername !== '' && !preg_match('/^[A-Za-z0-9_]{2,32}$/', $expectedUsername)) {
    json_error('Некорректное имя игрока.', 422, ['valid' => false, 'code' => 'invalid_username']);
}
if ($connectionUuid !== '' && !preg_match('/^[a-f0-9-]{32,36}$/', $connectionUuid)) {
    $connectionUuid = '';
}

$pdo = db();
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare(
        'SELECT gs.*,u.role,u.is_active,u.status
         FROM launcher_game_sessions gs
         INNER JOIN users u ON u.id=gs.user_id
         WHERE gs.token_hash=? AND gs.server_id=?
           AND gs.revoked_at IS NULL AND gs.expires_at>NOW()
         LIMIT 1 FOR UPDATE'
    );
    $stmt->execute([hash_token($token), $serverId]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$session || !(int) ($session['is_active'] ?? 0) || (string) ($session['status'] ?? 'active') === 'blocked') {
        $pdo->rollBack();
        json_error('Игровая сессия истекла или недействительна.', 401, [
            'valid' => false,
            'code' => 'session_expired',
        ]);
    }

    $sessionUsername = (string) ($session['username'] ?? '');
    if ($expectedUsername !== '' && mb_strtolower($expectedUsername) !== mb_strtolower($sessionUsername)) {
        $pdo->rollBack();
        json_error('Игровая сессия выпущена для другого аккаунта.', 401, [
            'valid' => false,
            'code' => 'username_mismatch',
        ]);
    }

    $savedConnectionUuid = strtolower(trim((string) ($session['connection_uuid'] ?? '')));
    if ($savedConnectionUuid !== '' && $connectionUuid !== '' && !hash_equals($savedConnectionUuid, $connectionUuid)) {
        $pdo->rollBack();
        json_error('Игровая сессия уже привязана к другому игровому профилю.', 401, [
            'valid' => false,
            'code' => 'connection_mismatch',
        ]);
    }

    $validationCount = (int) ($session['validation_count'] ?? 0);
    if ($validationCount >= 100) {
        $pdo->prepare('UPDATE launcher_game_sessions SET revoked_at=NOW() WHERE id=?')
            ->execute([(int) $session['id']]);
        $pdo->commit();
        json_error('Лимит переподключений исчерпан. Перезапустите игру из лаунчера.', 401, [
            'valid' => false,
            'code' => 'validation_limit_reached',
        ]);
    }

    $effectiveConnectionUuid = $savedConnectionUuid !== '' ? $savedConnectionUuid : $connectionUuid;
    $update = $pdo->prepare(
        'UPDATE launcher_game_sessions
         SET connection_uuid=?, used_at=COALESCE(used_at,NOW()),
             last_validated_at=NOW(), validation_count=validation_count+1
         WHERE id=? AND revoked_at IS NULL'
    );
    $update->execute([
        $effectiveConnectionUuid !== '' ? $effectiveConnectionUuid : null,
        (int) $session['id'],
    ]);
    if ($update->rowCount() < 1) {
        throw new RuntimeException('Игровая сессия была отозвана во время проверки.');
    }

    $canonicalUuid = launcher_player_uuid($session);
    $validationCount++;
    $pdo->commit();

    if ($validationCount === 1) {
        try {
            user_log_activity(
                (int) $session['user_id'],
                'game_session_validated',
                'Вход на сервер ' . (string) $server['slug']
                    . ($instanceId !== '' ? ' через ' . $instanceId : '')
            );
        } catch (Throwable $logError) {
            error_log('Game session activity [' . request_id() . ']: ' . $logError->getMessage());
        }
    }

    json_success([
        'valid' => true,
        'auth_version' => 1,
        'session_id' => (int) $session['id'],
        'validation_count' => $validationCount,
        'expires_at' => gmdate(DATE_ATOM, strtotime((string) $session['expires_at']) ?: time()),
        'server' => [
            'id' => $serverId,
            'slug' => (string) $server['slug'],
        ],
        'connection' => [
            'uuid' => $effectiveConnectionUuid,
            'instance_id' => $instanceId,
            'bridge_version' => $bridgeVersion,
        ],
        'user' => [
            'id' => (int) $session['user_id'],
            'username' => $sessionUsername,
            'uuid' => $canonicalUuid,
            'role' => (string) $session['role'],
        ],
    ], 'Игровая сессия подтверждена.');
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Game session validate [' . request_id() . ']: ' . $exception->getMessage());
    json_error('Не удалось проверить игровую сессию.', 500, [
        'valid' => false,
        'code' => 'validation_failed',
        'request_id' => request_id(),
    ]);
}
