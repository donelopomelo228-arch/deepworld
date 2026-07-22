<?php
declare(strict_types=1);

require_once __DIR__ . '/site_data.php';
require_once __DIR__ . '/server_monitor.php';

function deepworld_server_status_labels(): array
{
    return [
        'online' => 'Онлайн',
        'offline' => 'Оффлайн',
        'maintenance' => 'Технические работы',
        'development' => 'В разработке',
        'planned' => 'Планируется',
    ];
}

function deepworld_server_defaults(): array
{
    return [
        'id' => 0,
        'name' => 'Сервер DeepWorld',
        'slug' => '',
        'tagline' => 'Модовая сборка DeepWorld',
        'description' => '',
        'full_description' => '',
        'ip_address' => 'play.deepworld.site',
        'port' => 25565,
        'status' => 'development',
        'player_count' => 0,
        'max_players' => 100,
        'version' => 'Уточняется',
        'loader' => 'Forge / NeoForge',
        'loader_version' => '',
        'modpack_version' => 'В разработке',
        'category' => 'Модовая сборка',
        'mod_count' => 0,
        'ram_min' => 6,
        'ram_recommended' => 8,
        'difficulty' => 'Средняя',
        'pvp_mode' => 'По правилам сервера',
        'map_size' => 'Уточняется',
        'wipe_date' => null,
        'launcher_required' => true,
        'is_featured' => false,
        'features' => [],
        'key_mods' => [],
        'progression_steps' => [],
        'icon' => 'fa-cubes',
        'sort_order' => 0,
        'monitor_enabled' => false,
        'monitor_token' => '',
        'monitor_status' => 'offline',
        'monitor_message' => '',
        'last_heartbeat_at' => null,
        'tps' => null,
        'mspt' => null,
        'latency_ms' => null,
        'memory_used_mb' => null,
        'memory_max_mb' => null,
        'uptime_seconds' => null,
        'loaded_chunks' => null,
        'motd' => '',
        'player_list' => [],
    ];
}

function deepworld_normalize_server(array $row, array $base = []): array
{
    $server = array_merge(deepworld_server_defaults(), $base);
    foreach ($row as $key => $value) {
        if ($value !== null) $server[$key] = $value;
    }

    $server['id'] = (int)$server['id'];
    $server['port'] = max(1, (int)$server['port']);
    $server['player_count'] = max(0, (int)$server['player_count']);
    $server['max_players'] = max(1, (int)$server['max_players']);
    $server['mod_count'] = max(0, (int)$server['mod_count']);
    $server['ram_min'] = max(1, (int)$server['ram_min']);
    $server['ram_recommended'] = max($server['ram_min'], (int)$server['ram_recommended']);
    $server['launcher_required'] = filter_var($server['launcher_required'], FILTER_VALIDATE_BOOL);
    $server['is_featured'] = filter_var($server['is_featured'], FILTER_VALIDATE_BOOL);
    $server['features'] = deepworld_parse_list($server['features']);
    $server['key_mods'] = deepworld_parse_list($server['key_mods']);
    $server['progression_steps'] = deepworld_parse_list($server['progression_steps']);
    if (is_string($server['player_list'])) {
        $decodedPlayers = json_decode($server['player_list'], true);
        $server['player_list'] = is_array($decodedPlayers) ? $decodedPlayers : deepworld_parse_list($server['player_list']);
    } else {
        $server['player_list'] = is_array($server['player_list']) ? $server['player_list'] : [];
    }
    $server['status'] = strtolower(trim((string)$server['status']));
    if (!isset(deepworld_server_status_labels()[$server['status']])) $server['status'] = 'development';
    $server['icon'] = trim((string)$server['icon']) ?: deepworld_server_icon((string)$server['category']);
    $server['address'] = (string)$server['ip_address'] . ($server['port'] !== 25565 ? ':' . $server['port'] : '');
    $server['detail_url'] = '/servers/' . rawurlencode((string)$server['slug']);
    $server['monitoring_url'] = '/servers/' . rawurlencode((string)$server['slug']) . '/monitoring';
    return deepworld_monitor_merge($server);
}

/** @return array<int,array<string,mixed>> */
function deepworld_server_catalog(): array
{
    $fallback = deepworld_servers_fallback();
    $fallbackBySlug = [];
    foreach ($fallback as $item) $fallbackBySlug[(string)$item['slug']] = $item;

    if (!db_table_exists('servers')) {
        return array_map(static fn(array $item): array => deepworld_normalize_server($item), $fallback);
    }

    try {
        $rows = db()->query('SELECT * FROM servers ORDER BY sort_order ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) return array_map(static fn(array $item): array => deepworld_normalize_server($item), $fallback);

        $legacyMap = [
            'survival' => 'industrial',
            'creative' => 'arcana',
            'minigames' => 'frontier',
        ];
        $legacyNames = ['Основной мир', 'DeepWorld Survival', 'Творческий мир', 'Мини-игры', 'DeepWorld Adventure', 'DeepWorld Events'];
        $result = [];
        foreach ($rows as $row) {
            $slug = (string)($row['slug'] ?? '');
            $base = $fallbackBySlug[$slug] ?? [];
            if (!$base && isset($legacyMap[$slug]) && in_array((string)($row['name'] ?? ''), $legacyNames, true)) {
                $base = $fallbackBySlug[$legacyMap[$slug]] ?? [];
                $runtime = [
                    'id' => $row['id'] ?? 0,
                    'status' => $row['status'] ?? $base['status'] ?? 'development',
                    'player_count' => $row['player_count'] ?? 0,
                    'max_players' => $row['max_players'] ?? $base['max_players'] ?? 100,
                ];
                $row = array_merge($base, $runtime);
            }
            $result[] = deepworld_normalize_server($row, $base);
        }
        usort($result, static fn(array $a, array $b): int => [(int)$a['sort_order'], (int)$a['id']] <=> [(int)$b['sort_order'], (int)$b['id']]);
        return $result;
    } catch (Throwable $e) {
        error_log('Server catalog: ' . $e->getMessage());
        return array_map(static fn(array $item): array => deepworld_normalize_server($item), $fallback);
    }
}

function deepworld_find_server(string $slug): ?array
{
    $slug = trim($slug);
    if ($slug === '') return null;
    foreach (deepworld_server_catalog() as $server) {
        if (hash_equals((string)$server['slug'], $slug)) return $server;
    }
    return null;
}
