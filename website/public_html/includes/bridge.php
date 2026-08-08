<?php
declare(strict_types=1);

/**
 * DeepWorld Bridge protocol helpers.
 * Website protocol version: 2.
 */
function deepworld_bridge_protocol_version(): int
{
    return 2;
}

function deepworld_bridge_command_types(): array
{
    return [
        'broadcast' => ['label' => 'Объявление на сервере', 'icon' => 'fa-bullhorn', 'player_required' => false],
        'run_console' => ['label' => 'Команда консоли', 'icon' => 'fa-terminal', 'player_required' => false],
        'give_item' => ['label' => 'Выдать предмет', 'icon' => 'fa-cube', 'player_required' => true],
        'grant_permission' => ['label' => 'Выдать право / привилегию', 'icon' => 'fa-key', 'player_required' => true],
        'grant_group' => ['label' => 'Выдать LP-группу', 'icon' => 'fa-crown', 'player_required' => true],
        'revoke_group' => ['label' => 'Снять LP-группу', 'icon' => 'fa-crown', 'player_required' => true],
        'kick_player' => ['label' => 'Отключить игрока', 'icon' => 'fa-user-slash', 'player_required' => true],
        'sync_player' => ['label' => 'Синхронизировать игрока', 'icon' => 'fa-arrows-rotate', 'player_required' => true],
        'reload_config' => ['label' => 'Перезагрузить Bridge', 'icon' => 'fa-rotate', 'player_required' => false],
    ];
}

/**
 * Queue Bridge commands so in-game LuckPerms staff groups match website roles.
 * Currently only {@see user_roles_synced_to_luckperms()} (admin).
 *
 * @return int number of commands queued
 */
function deepworld_bridge_sync_staff_role(
    string $playerName,
    string $oldRole,
    string $newRole,
    ?int $userId = null,
    ?int $createdBy = null
): int {
    if (!deepworld_bridge_available()) {
        return 0;
    }

    $playerName = mb_substr(trim($playerName), 0, 32);
    if ($playerName === '') {
        return 0;
    }

    $synced = user_roles_synced_to_luckperms();
    $oldGroup = in_array($oldRole, $synced, true) ? user_role_luckperms_group($oldRole) : null;
    $newGroup = in_array($newRole, $synced, true) ? user_role_luckperms_group($newRole) : null;
    if ($oldGroup === $newGroup) {
        return 0;
    }

    $servers = db()->query(
        "SELECT id FROM servers
         WHERE bridge_enabled=1
           AND bridge_token IS NOT NULL
           AND bridge_token<>''"
    )->fetchAll(PDO::FETCH_ASSOC);
    if (!$servers) {
        return 0;
    }

    $queued = 0;
    foreach ($servers as $server) {
        $serverId = (int) ($server['id'] ?? 0);
        if ($serverId < 1) {
            continue;
        }
        if ($oldGroup !== null) {
            deepworld_bridge_queue_command(
                $serverId,
                'revoke_group',
                ['group' => $oldGroup],
                $playerName,
                null,
                $userId,
                $createdBy,
                9
            );
            $queued++;
        }
        if ($newGroup !== null) {
            deepworld_bridge_queue_command(
                $serverId,
                'grant_group',
                ['group' => $newGroup, 'duration' => 'permanent'],
                $playerName,
                null,
                $userId,
                $createdBy,
                9
            );
            $queued++;
        }
        deepworld_bridge_queue_command(
            $serverId,
            'sync_player',
            ['role' => $newRole],
            $playerName,
            null,
            $userId,
            $createdBy,
            8
        );
        $queued++;
    }

    return $queued;
}

function deepworld_bridge_status_labels(): array
{
    return [
        'pending' => 'Ожидает',
        'claimed' => 'Получена сервером',
        'completed' => 'Выполнена',
        'failed' => 'Ошибка',
        'cancelled' => 'Отменена',
    ];
}

function deepworld_bridge_available(): bool
{
    return db_table_exists('bridge_commands')
        && db_table_exists('bridge_player_stats')
        && db_table_exists('bridge_events')
        && db_table_exists('servers')
        && db_column_exists('servers', 'bridge_token')
        && db_column_exists('servers', 'bridge_enabled');
}

function deepworld_bridge_token_from_request(): string
{
    $authorization = trim((string) (request_header('Authorization') ?? $_SERVER['HTTP_AUTHORIZATION'] ?? ''));
    if (preg_match('/^Bearer\s+(.+)$/i', $authorization, $match)) {
        return trim((string)$match[1]);
    }

    return trim((string)($_SERVER['HTTP_X_DEEPWORLD_TOKEN'] ?? ''));
}

/** @return array<string,mixed> */
function deepworld_bridge_authenticate(array $payload): array
{
    if (!deepworld_bridge_available()) {
        json_error('DeepWorld Bridge ещё не установлен. Обновите структуру базы данных.', 503);
    }

    $slug = strtolower(trim((string)($payload['server'] ?? $payload['slug'] ?? '')));
    $token = deepworld_bridge_token_from_request();
    if ($slug === '' || $token === '') {
        json_error('Не указан сервер или токен Bridge.', 401);
    }

    $stmt = db()->prepare('SELECT * FROM servers WHERE slug=? LIMIT 1');
    $stmt->execute([$slug]);
    $server = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$server || empty($server['bridge_enabled']) || empty($server['bridge_token'])) {
        json_error('Bridge для этого сервера выключен.', 403);
    }
    if (!hash_equals((string)$server['bridge_token'], $token)) {
        json_error('Неверный токен DeepWorld Bridge.', 403);
    }

    return $server;
}

function deepworld_bridge_touch(int $serverId, array $payload = []): void
{
    $version = mb_substr(trim((string)($payload['bridge_version'] ?? $payload['version'] ?? '')), 0, 50);
    $instance = mb_substr(trim((string)($payload['instance_id'] ?? '')), 0, 100);
    $capabilities = $payload['capabilities'] ?? [];
    if (!is_array($capabilities)) {
        $capabilities = [];
    }
    $capabilities = array_values(array_slice(array_filter(array_map(
        static fn(mixed $value): string => mb_substr(trim((string)$value), 0, 60),
        $capabilities
    )), 0, 50));

    $stmt = db()->prepare(
        'UPDATE servers
         SET bridge_last_seen_at=NOW(), bridge_version=?, bridge_instance_id=?, bridge_capabilities=?, updated_at=NOW()
         WHERE id=?'
    );
    $stmt->execute([
        $version !== '' ? $version : null,
        $instance !== '' ? $instance : null,
        $capabilities ? json_encode($capabilities, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
        $serverId,
    ]);
}

function deepworld_bridge_is_connected(array $server, int $staleAfter = 90): bool
{
    if (empty($server['bridge_enabled'])) {
        return false;
    }
    $lastSeen = trim((string)($server['bridge_last_seen_at'] ?? ''));
    $timestamp = $lastSeen !== '' ? strtotime($lastSeen) : false;
    return $timestamp !== false && $timestamp >= time() - max(30, $staleAfter);
}

/**
 * @param array<string,mixed> $payload
 */
function deepworld_bridge_queue_command(
    int $serverId,
    string $type,
    array $payload = [],
    ?string $playerName = null,
    ?string $playerUuid = null,
    ?int $userId = null,
    ?int $createdBy = null,
    int $priority = 5,
    ?string $idempotencyKey = null
): int {
    if (!deepworld_bridge_available()) {
        throw new RuntimeException('Модуль Bridge ещё не установлен.');
    }
    if (!isset(deepworld_bridge_command_types()[$type])) {
        throw new InvalidArgumentException('Неизвестный тип команды Bridge.');
    }

    $playerName = $playerName !== null ? mb_substr(trim($playerName), 0, 32) : null;
    $playerUuid = $playerUuid !== null ? mb_substr(trim($playerUuid), 0, 36) : null;
    $priority = max(1, min(10, $priority));
    $idempotencyKey = $idempotencyKey !== null && trim($idempotencyKey) !== ''
        ? mb_substr(trim($idempotencyKey), 0, 190)
        : bin2hex(random_bytes(16));

    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    if (strlen($json) > 65535) {
        throw new RuntimeException('Данные команды слишком большие.');
    }

    $stmt = db()->prepare(
        'INSERT INTO bridge_commands
         (server_id,user_id,player_name,player_uuid,command_type,payload,status,idempotency_key,priority,available_at,created_by,created_at,updated_at)
         VALUES(?,?,?,?,?,?,\'pending\',?,?,NOW(),?,NOW(),NOW())'
    );
    $stmt->execute([
        $serverId,
        $userId !== null && $userId > 0 ? $userId : null,
        $playerName !== '' ? $playerName : null,
        $playerUuid !== '' ? $playerUuid : null,
        $type,
        $json,
        $idempotencyKey,
        $priority,
        $createdBy !== null && $createdBy > 0 ? $createdBy : null,
    ]);

    return (int)db()->lastInsertId();
}

/** @return array<int,array<string,mixed>> */
function deepworld_bridge_claim_commands(int $serverId, string $instanceId, int $limit = 20): array
{
    $limit = max(1, min(50, $limit));
    $instanceId = mb_substr(trim($instanceId), 0, 100);

    db()->beginTransaction();
    try {
        // Возвращаем в очередь команды, которые сервер забрал, но не подтвердил.
        $reset = db()->prepare(
            "UPDATE bridge_commands
             SET status='pending', claimed_at=NULL, claimed_by=NULL, updated_at=NOW()
             WHERE server_id=? AND status='claimed' AND claimed_at<DATE_SUB(NOW(), INTERVAL 5 MINUTE) AND attempts<5"
        );
        $reset->execute([$serverId]);

        $stmt = db()->prepare(
            "SELECT id
             FROM bridge_commands
             WHERE server_id=? AND status='pending' AND available_at<=NOW() AND attempts<5
             ORDER BY priority DESC,id ASC
             LIMIT {$limit}
             FOR UPDATE"
        );
        $stmt->execute([$serverId]);
        $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

        if (!$ids) {
            db()->commit();
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $params = array_merge([$instanceId !== '' ? $instanceId : null], $ids);
        db()->prepare(
            "UPDATE bridge_commands
             SET status='claimed',claimed_at=NOW(),claimed_by=?,attempts=attempts+1,updated_at=NOW()
             WHERE id IN ({$placeholders}) AND status='pending'"
        )->execute($params);

        $stmt = db()->prepare(
            "SELECT id,server_id,user_id,player_name,player_uuid,command_type,payload,idempotency_key,priority,attempts,created_at
             FROM bridge_commands WHERE id IN ({$placeholders}) AND status='claimed' ORDER BY priority DESC,id ASC"
        );
        $stmt->execute($ids);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    }

    foreach ($rows as &$row) {
        $decoded = json_decode((string)($row['payload'] ?? '{}'), true);
        $row['payload'] = is_array($decoded) ? $decoded : [];
        $row['id'] = (int)$row['id'];
        $row['server_id'] = (int)$row['server_id'];
        $row['user_id'] = !empty($row['user_id']) ? (int)$row['user_id'] : null;
        $row['priority'] = (int)$row['priority'];
        $row['attempts'] = (int)$row['attempts'];
    }
    unset($row);

    return $rows;
}

/** @return array<string,mixed>|null */
function deepworld_bridge_complete_command(int $serverId, int $commandId, string $status, array $result = [], string $error = ''): ?array
{
    $status = $status === 'completed' ? 'completed' : 'failed';
    $error = mb_substr(trim($error), 0, 500);
    $resultJson = json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

    $stmt = db()->prepare(
        "UPDATE bridge_commands
         SET status=?,result=?,error_message=?,completed_at=NOW(),updated_at=NOW()
         WHERE id=? AND server_id=? AND status='claimed'"
    );
    $stmt->execute([$status, $resultJson, $error !== '' ? $error : null, $commandId, $serverId]);
    if ($stmt->rowCount() < 1) {
        return null;
    }

    $stmt = db()->prepare('SELECT * FROM bridge_commands WHERE id=? AND server_id=? LIMIT 1');
    $stmt->execute([$commandId, $serverId]);
    $command = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($command && !empty($command['user_id'])) {
        $success = $status === 'completed';
        notification_user(
            (int)$command['user_id'],
            'server',
            $success ? 'Игровая операция выполнена' : 'Не удалось выполнить игровую операцию',
            $success
                ? 'Сервер подтвердил выполнение операции ' . (string)$command['command_type'] . '.'
                : 'Сервер сообщил об ошибке: ' . ($error !== '' ? $error : 'причина не указана'),
            '/pages/game_profile.php',
            $success ? 'fa-circle-check' : 'fa-triangle-exclamation',
            $success ? 'normal' : 'high',
            null,
            'bridge-command-' . $commandId . '-' . $status
        );
    }

    return $command;
}



/**
 * Apply monitoring data delivered inside an authenticated Bridge cycle.
 * This removes the need to expose a second monitor token to the game server.
 *
 * @param array<string,mixed> $monitor
 * @return array<string,mixed>
 */
function deepworld_bridge_apply_monitor_snapshot(int $serverId, array $monitor): array
{
    if (!db_table_exists('servers')) {
        throw new RuntimeException('Таблица серверов не установлена.');
    }

    $stmt = db()->prepare('SELECT id,slug,max_players FROM servers WHERE id=? LIMIT 1');
    $stmt->execute([$serverId]);
    $server = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$server) {
        throw new RuntimeException('Сервер Bridge не найден.');
    }

    $allowedStatuses = ['online','maintenance','starting','development','offline'];
    $status = strtolower(trim((string)($monitor['status'] ?? 'online')));
    if (!in_array($status, $allowedStatuses, true)) {
        $status = 'online';
    }
    $players = max(0, min(100000, (int)($monitor['players'] ?? 0)));
    $maxPlayers = max(1, min(100000, (int)($monitor['max_players'] ?? $server['max_players'] ?? 100)));
    $tps = isset($monitor['tps']) ? max(0.0, min(20.0, (float)$monitor['tps'])) : null;
    $mspt = isset($monitor['mspt']) ? max(0.0, min(100000.0, (float)$monitor['mspt'])) : null;
    $latency = isset($monitor['latency_ms']) ? max(0, min(600000, (int)$monitor['latency_ms'])) : null;
    $memoryUsed = isset($monitor['memory_used_mb']) ? max(0, (int)$monitor['memory_used_mb']) : null;
    $memoryMax = isset($monitor['memory_max_mb']) ? max(0, (int)$monitor['memory_max_mb']) : null;
    $uptime = isset($monitor['uptime_seconds']) ? max(0, (int)$monitor['uptime_seconds']) : null;
    $chunks = isset($monitor['loaded_chunks']) ? max(0, (int)$monitor['loaded_chunks']) : null;
    $motd = mb_substr(trim((string)($monitor['motd'] ?? '')), 0, 500);
    $message = mb_substr(trim((string)($monitor['message'] ?? '')), 0, 500);
    $playerList = is_array($monitor['player_list'] ?? null) ? $monitor['player_list'] : [];
    $playerList = array_slice(array_values(array_unique(array_filter(array_map(
        static fn(mixed $value): string => mb_substr(trim((string)$value), 0, 32),
        $playerList
    )))), 0, 100);

    db()->prepare(
        'UPDATE servers SET monitor_enabled=1,monitor_status=?,status=?,player_count=?,max_players=?,tps=?,mspt=?,latency_ms=?,
         memory_used_mb=?,memory_max_mb=?,uptime_seconds=?,loaded_chunks=?,motd=?,monitor_message=?,player_list=?,
         last_heartbeat_at=NOW(),updated_at=NOW() WHERE id=?'
    )->execute([
        $status,$status,$players,$maxPlayers,$tps,$mspt,$latency,$memoryUsed,$memoryMax,$uptime,$chunks,
        $motd,$message,json_encode($playerList, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),$serverId,
    ]);

    if (db_table_exists('server_monitor_samples')) {
        $lastStmt = db()->prepare('SELECT recorded_at FROM server_monitor_samples WHERE server_id=? ORDER BY id DESC LIMIT 1');
        $lastStmt->execute([$serverId]);
        $last = $lastStmt->fetchColumn();
        if (!$last || strtotime((string)$last) <= time() - 60) {
            db()->prepare(
                'INSERT INTO server_monitor_samples(server_id,players,max_players,tps,mspt,latency_ms,status,recorded_at)
                 VALUES(?,?,?,?,?,?,?,NOW())'
            )->execute([$serverId,$players,$maxPlayers,$tps,$mspt,$latency,$status]);
        }
    }

    return [
        'status' => $status,
        'players' => $players,
        'max_players' => $maxPlayers,
        'received_at' => date(DATE_ATOM),
    ];
}

function deepworld_bridge_resolve_user_id(string $playerName): ?int
{
    $playerName = trim($playerName);
    if ($playerName === '' || !db_table_exists('users')) {
        return null;
    }
    $stmt = db()->prepare('SELECT id FROM users WHERE username=? LIMIT 1');
    $stmt->execute([$playerName]);
    $id = $stmt->fetchColumn();
    return $id !== false ? (int)$id : null;
}

/** @param array<int,array<string,mixed>> $players */
function deepworld_bridge_sync_players(int $serverId, array $players, bool $snapshot = true): int
{
    $players = array_slice($players, 0, 250);
    if ($snapshot) {
        db()->prepare('UPDATE bridge_player_stats SET online=0,updated_at=NOW() WHERE server_id=?')->execute([$serverId]);
    }

    $stmt = db()->prepare(
        'INSERT INTO bridge_player_stats
         (server_id,user_id,player_uuid,player_name,online,first_seen_at,last_seen_at,playtime_seconds,kills,deaths,advancements,last_dimension,data_json,created_at,updated_at)
         VALUES(?,?,?,?,?,NOW(),NOW(),?,?,?,?,?,?,NOW(),NOW())
         ON DUPLICATE KEY UPDATE
           user_id=COALESCE(VALUES(user_id),user_id),player_name=VALUES(player_name),online=VALUES(online),last_seen_at=NOW(),
           playtime_seconds=VALUES(playtime_seconds),kills=VALUES(kills),deaths=VALUES(deaths),advancements=VALUES(advancements),
           last_dimension=VALUES(last_dimension),data_json=VALUES(data_json),updated_at=NOW()'
    );

    $count = 0;
    foreach ($players as $player) {
        if (!is_array($player)) {
            continue;
        }
        $uuid = strtolower(trim((string)($player['uuid'] ?? '')));
        $name = mb_substr(trim((string)($player['name'] ?? $player['username'] ?? '')), 0, 32);
        if ($uuid === '' || $name === '') {
            continue;
        }
        $uuid = mb_substr($uuid, 0, 36);
        $userId = deepworld_bridge_resolve_user_id($name);
        $online = !empty($player['online']) ? 1 : 0;
        $playtime = max(0, (int)($player['playtime_seconds'] ?? 0));
        $kills = max(0, (int)($player['kills'] ?? 0));
        $deaths = max(0, (int)($player['deaths'] ?? 0));
        $advancements = max(0, (int)($player['advancements'] ?? 0));
        $dimension = mb_substr(trim((string)($player['dimension'] ?? $player['last_dimension'] ?? '')), 0, 100);
        $data = $player['data'] ?? [];
        if (!is_array($data)) {
            $data = [];
        }
        $dataJson = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($dataJson === false || strlen($dataJson) > 20000) {
            $dataJson = '{}';
        }
        $stmt->execute([
            $serverId,
            $userId,
            $uuid,
            $name,
            $online,
            $playtime,
            $kills,
            $deaths,
            $advancements,
            $dimension !== '' ? $dimension : null,
            $dataJson,
        ]);
        $count++;
    }

    return $count;
}

/** @param array<int,array<string,mixed>> $events */
function deepworld_bridge_store_events(int $serverId, array $events): int
{
    $events = array_slice($events, 0, 100);
    $stmt = db()->prepare(
        'INSERT INTO bridge_events(server_id,event_type,player_uuid,player_name,payload,created_at)
         VALUES(?,?,?,?,?,NOW())'
    );
    $count = 0;
    foreach ($events as $event) {
        if (!is_array($event)) {
            continue;
        }
        $type = mb_substr(trim((string)($event['type'] ?? 'event')), 0, 64);
        $uuid = mb_substr(trim((string)($event['player_uuid'] ?? $event['uuid'] ?? '')), 0, 36);
        $name = mb_substr(trim((string)($event['player_name'] ?? $event['player'] ?? '')), 0, 32);
        $payload = $event['payload'] ?? $event['data'] ?? [];
        if (!is_array($payload)) {
            $payload = ['value' => mb_substr((string)$payload, 0, 1000)];
        }
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false || strlen($json) > 20000) {
            $json = '{}';
        }
        $stmt->execute([$serverId, $type !== '' ? $type : 'event', $uuid !== '' ? $uuid : null, $name !== '' ? $name : null, $json]);
        $count++;
    }
    return $count;
}

function deepworld_bridge_format_duration(int $seconds): string
{
    if ($seconds < 60) {
        return $seconds . ' сек';
    }
    $days = intdiv($seconds, 86400);
    $hours = intdiv($seconds % 86400, 3600);
    $minutes = intdiv($seconds % 3600, 60);
    if ($days > 0) {
        return $days . ' д ' . $hours . ' ч';
    }
    if ($hours > 0) {
        return $hours . ' ч ' . $minutes . ' мин';
    }
    return $minutes . ' мин';
}
