<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/server_catalog.php');
require_once app_path('includes/server_monitor.php');

$labels = deepworld_server_status_labels();
$servers = array_map(static function (array $server) use ($labels): array {
    $status = (string)$server['status'];
    return [
        'id' => (int)$server['id'],
        'slug' => (string)$server['slug'],
        'name' => (string)$server['name'],
        'category' => (string)$server['category'],
        'version' => (string)$server['version'],
        'loader' => (string)$server['loader'],
        'mod_count' => (int)$server['mod_count'],
        'status' => $status,
        'status_label' => $labels[$status] ?? 'Неизвестно',
        'player_count' => (int)$server['player_count'],
        'max_players' => (int)$server['max_players'],
        'detail_url' => (string)$server['detail_url'],
        'monitoring_url' => (string)$server['monitoring_url'],
        'tps' => $server['tps'],
        'mspt' => $server['mspt'],
        'latency_ms' => $server['latency_ms'],
        'last_heartbeat_at' => (string)$server['last_heartbeat_at'],
        'monitoring_enabled' => (bool)$server['monitor_enabled'],
    ];
}, deepworld_server_catalog());

json_success(['servers' => $servers, 'updated_at' => date(DATE_ATOM)], 'Статусы модовых серверов обновлены');
