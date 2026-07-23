<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/config/bootstrap.php';
require_method('GET');

$gameSessionReady = db_table_exists('launcher_game_sessions')
    && db_column_exists('launcher_game_sessions', 'connection_uuid')
    && db_column_exists('launcher_game_sessions', 'validation_count')
    && db_column_exists('launcher_game_sessions', 'last_validated_at')
    && db_column_exists('launcher_game_sessions', 'revoked_at');

json_success([
    'service' => 'DeepWorld Launcher API',
    'api_version' => '1.2',
    'manifest_schemas' => [2],
    'features' => [
        'refresh_tokens',
        'manifest_v2',
        'crash_reports',
        'game_process_auth_v1',
        'game_reconnect',
    ],
    'site_version' => trim((string) @file_get_contents(app_path('VERSION'))),
    'server_time' => gmdate(DATE_ATOM),
    'ready' => db_table_exists('launcher_auth_tokens')
        && db_table_exists('launcher_app_releases')
        && db_table_exists('modpack_releases')
        && db_table_exists('launcher_crash_reports')
        && $gameSessionReady
        && db_table_exists('launcher_events'),
]);
