<?php
declare(strict_types=1);

function deepworld_monitor_stale_after(): int
{
    return 120;
}

function deepworld_monitor_status_labels(): array
{
    return [
        'online' => 'Онлайн',
        'maintenance' => 'Технические работы',
        'offline' => 'Выключен',
        'development' => 'В разработке',
        'planned' => 'Планируется',
    ];
}

function deepworld_monitor_is_fresh(array $server): bool
{
    $last = trim((string)($server['last_heartbeat_at'] ?? ''));
    if ($last === '') return false;
    $time = strtotime($last);
    return $time !== false && $time >= time() - deepworld_monitor_stale_after();
}

function deepworld_monitor_merge(array $server): array
{
    $enabled = filter_var($server['monitor_enabled'] ?? false, FILTER_VALIDATE_BOOL);
    $fresh = $enabled && deepworld_monitor_is_fresh($server);
    $server['monitor_fresh'] = $fresh;
    $server['monitor_enabled'] = $enabled;
    $server['last_heartbeat_at'] = (string)($server['last_heartbeat_at'] ?? '');
    $server['tps'] = isset($server['tps']) ? (float)$server['tps'] : null;
    $server['mspt'] = isset($server['mspt']) ? (float)$server['mspt'] : null;
    $server['latency_ms'] = isset($server['latency_ms']) ? (int)$server['latency_ms'] : null;
    $server['memory_used_mb'] = isset($server['memory_used_mb']) ? (int)$server['memory_used_mb'] : null;
    $server['memory_max_mb'] = isset($server['memory_max_mb']) ? (int)$server['memory_max_mb'] : null;
    $server['uptime_seconds'] = isset($server['uptime_seconds']) ? (int)$server['uptime_seconds'] : null;
    $server['loaded_chunks'] = isset($server['loaded_chunks']) ? (int)$server['loaded_chunks'] : null;
    $server['player_list'] = deepworld_parse_list($server['player_list'] ?? []);
    $server['motd'] = trim((string)($server['motd'] ?? ''));
    $server['monitor_message'] = trim((string)($server['monitor_message'] ?? ''));

    if ($enabled) {
        if ($fresh) {
            $status = strtolower((string)($server['monitor_status'] ?? 'online'));
            if (!isset(deepworld_monitor_status_labels()[$status])) $status = 'online';
            $server['status'] = $status;
        } else {
            $server['status'] = 'offline';
            $server['player_count'] = 0;
            if ($server['monitor_message'] === '') $server['monitor_message'] = 'Нет свежих данных от игрового сервера';
        }
    }
    return $server;
}

function deepworld_monitor_public(array $server): array
{
    $status = (string)($server['status'] ?? 'offline');
    return [
        'id' => (int)$server['id'],
        'slug' => (string)$server['slug'],
        'name' => (string)$server['name'],
        'version' => (string)$server['version'],
        'status' => $status,
        'status_label' => deepworld_monitor_status_labels()[$status] ?? 'Неизвестно',
        'players' => (int)$server['player_count'],
        'max_players' => (int)$server['max_players'],
        'tps' => $server['tps'],
        'mspt' => $server['mspt'],
        'latency_ms' => $server['latency_ms'],
        'memory_used_mb' => $server['memory_used_mb'],
        'memory_max_mb' => $server['memory_max_mb'],
        'uptime_seconds' => $server['uptime_seconds'],
        'loaded_chunks' => $server['loaded_chunks'],
        'motd' => $server['motd'],
        'message' => $server['monitor_message'],
        'player_list' => $server['player_list'],
        'last_heartbeat_at' => $server['last_heartbeat_at'],
        'fresh' => (bool)$server['monitor_fresh'],
        'monitoring_enabled' => (bool)$server['monitor_enabled'],
        'detail_url' => (string)$server['detail_url'],
        'monitoring_url' => '/servers/' . rawurlencode((string)$server['slug']) . '/monitoring',
    ];
}

function deepworld_monitor_history(int $serverId, int $hours = 24): array
{
    if (!db_table_exists('server_monitor_samples')) return [];
    $hours = max(1, min(168, $hours));
    $stmt = db()->prepare('SELECT players,tps,mspt,latency_ms,status,recorded_at FROM server_monitor_samples WHERE server_id=? AND recorded_at>=DATE_SUB(NOW(),INTERVAL ' . $hours . ' HOUR) ORDER BY recorded_at ASC');
    $stmt->execute([$serverId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function deepworld_monitor_format_uptime(?int $seconds): string
{
    if (!$seconds || $seconds < 1) return '—';
    $days = intdiv($seconds, 86400);
    $hours = intdiv($seconds % 86400, 3600);
    $minutes = intdiv($seconds % 3600, 60);
    if ($days > 0) return $days . ' д ' . $hours . ' ч';
    if ($hours > 0) return $hours . ' ч ' . $minutes . ' мин';
    return $minutes . ' мин';
}
