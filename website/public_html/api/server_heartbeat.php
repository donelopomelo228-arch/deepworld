<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/server_monitor.php');
require_post();

if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 262144) json_error('Тело запроса слишком большое.', 413);
if (!db_table_exists('servers')) json_error('Таблица серверов не установлена.', 503);

$payload = request_json();
$slug = strtolower(trim((string) ($payload['slug'] ?? '')));
$authorization = request_header('Authorization') ?? '';
$token = str_starts_with($authorization, 'Bearer ') ? trim(substr($authorization, 7)) : trim((string) ($payload['token'] ?? ''));
if (!preg_match('/^[a-z0-9-]{2,100}$/', $slug) || $token === '') json_error('Не указан сервер или токен.', 401);

$stmt = db()->prepare('SELECT id,slug,monitor_token,max_players FROM servers WHERE slug=? LIMIT 1');
$stmt->execute([$slug]);
$server = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$server || empty($server['monitor_token']) || !hash_equals((string) $server['monitor_token'], $token)) json_error('Неверный токен мониторинга.', 403);

$status = strtolower(trim((string) ($payload['status'] ?? 'online')));
if (!isset(deepworld_monitor_status_labels()[$status])) $status = 'online';
$players = max(0, min(100000, (int) ($payload['players'] ?? 0)));
$maxPlayers = max(1, min(100000, (int) ($payload['max_players'] ?? $server['max_players'] ?? 100)));
$tps = isset($payload['tps']) ? max(0, min(20.0, (float) $payload['tps'])) : null;
$mspt = isset($payload['mspt']) ? max(0, min(100000, (float) $payload['mspt'])) : null;
$latency = isset($payload['latency_ms']) ? max(0, min(600000, (int) $payload['latency_ms'])) : null;
$memoryUsed = isset($payload['memory_used_mb']) ? max(0, (int) $payload['memory_used_mb']) : null;
$memoryMax = isset($payload['memory_max_mb']) ? max(0, (int) $payload['memory_max_mb']) : null;
$uptime = isset($payload['uptime_seconds']) ? max(0, (int) $payload['uptime_seconds']) : null;
$chunks = isset($payload['loaded_chunks']) ? max(0, (int) $payload['loaded_chunks']) : null;
$motd = mb_substr(trim((string) ($payload['motd'] ?? '')), 0, 500);
$message = mb_substr(trim((string) ($payload['message'] ?? '')), 0, 500);
$playerList = is_array($payload['player_list'] ?? null) ? $payload['player_list'] : [];
$playerList = array_slice(array_values(array_unique(array_filter(array_map(
    static fn(mixed $value): string => mb_substr(trim((string) $value), 0, 32),
    $playerList
)))), 0, 100);

try {
    db()->beginTransaction();
    db()->prepare('UPDATE servers SET monitor_enabled=1,monitor_status=?,status=?,player_count=?,max_players=?,tps=?,mspt=?,latency_ms=?,memory_used_mb=?,memory_max_mb=?,uptime_seconds=?,loaded_chunks=?,motd=?,monitor_message=?,player_list=?,last_heartbeat_at=NOW(),updated_at=NOW() WHERE id=?')
        ->execute([$status,$status,$players,$maxPlayers,$tps,$mspt,$latency,$memoryUsed,$memoryMax,$uptime,$chunks,$motd,$message,json_encode($playerList,JSON_UNESCAPED_UNICODE),(int)$server['id']]);
    if (db_table_exists('server_monitor_samples')) {
        $stmt = db()->prepare('SELECT recorded_at FROM server_monitor_samples WHERE server_id=? ORDER BY id DESC LIMIT 1');
        $stmt->execute([(int) $server['id']]);
        $last = $stmt->fetchColumn();
        if (!$last || strtotime((string) $last) <= time() - 60) {
            db()->prepare('INSERT INTO server_monitor_samples(server_id,players,max_players,tps,mspt,latency_ms,status,recorded_at) VALUES(?,?,?,?,?,?,?,NOW())')
                ->execute([(int)$server['id'],$players,$maxPlayers,$tps,$mspt,$latency,$status]);
        }
    }
    db()->commit();
    json_success(['server' => $slug, 'received_at' => date(DATE_ATOM)], 'Heartbeat принят.');
} catch (Throwable $exception) {
    if (db()->inTransaction()) db()->rollBack();
    error_log('Heartbeat [' . request_id() . ']: ' . $exception->getMessage());
    json_error('Не удалось сохранить heartbeat.', 500);
}
