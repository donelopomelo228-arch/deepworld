<?php
declare(strict_types=1);
require_once dirname(__DIR__, 3) . '/config/bootstrap.php';
require_method('GET');
json_success([
    'service' => 'DeepWorld Launcher API',
    'api_version' => '1.1',
    'manifest_schemas' => [2],
    'site_version' => trim((string) @file_get_contents(app_path('VERSION'))),
    'server_time' => gmdate(DATE_ATOM),
    'ready' => db_table_exists('launcher_auth_tokens')
        && db_table_exists('launcher_app_releases')
        && db_table_exists('modpack_releases')
        && db_table_exists('launcher_crash_reports')
        && db_table_exists('launcher_game_sessions')
        && db_table_exists('launcher_events'),
]);
