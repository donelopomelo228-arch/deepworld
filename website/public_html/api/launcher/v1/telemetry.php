<?php
declare(strict_types=1);
require_once dirname(__DIR__, 3) . '/config/bootstrap.php';
require_post();
$user = launcher_require_access_user();
if (!db_table_exists('launcher_events')) json_success([], 'Телеметрия временно недоступна.');

$data = request_json();
$event = strtolower(trim((string) ($data['event'] ?? '')));
$allowed = [
    'workspace_opened', 'install_started', 'install_completed', 'install_failed',
    'repair_started', 'repair_completed', 'game_started', 'game_stopped',
    'game_crashed', 'launcher_started', 'launcher_updated', 'java_installed',
];
if (!in_array($event, $allowed, true)) json_error('Некорректное событие.', 422);

$deviceId = mb_substr(trim((string) ($data['device_id'] ?? $user['device_id'] ?? '')), 0, 100);
$appVersion = mb_substr(trim((string) ($data['app_version'] ?? '')), 0, 50);
$platform = mb_substr(trim((string) ($data['platform'] ?? '')), 0, 30);
$serverSlug = mb_substr(strtolower(trim((string) ($data['server_slug'] ?? ''))), 0, 100);
$releaseVersion = mb_substr(trim((string) ($data['version'] ?? '')), 0, 50);
$message = mb_substr(trim((string) ($data['message'] ?? '')), 0, 1000);
$metadata = is_array($data['metadata'] ?? null) ? $data['metadata'] : [];
if (count($metadata) > 50) $metadata = array_slice($metadata, 0, 50, true);
$jsonMetadata = json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if (!is_string($jsonMetadata) || strlen($jsonMetadata) > 30000) $jsonMetadata = '{}';

$limit = rate_limit_consume('launcher.telemetry.user', (string) $user['id'], 180, 3600, 3600);
if (!$limit['allowed']) json_success([], 'Событие пропущено.');

try {
    db()->prepare(
        'INSERT INTO launcher_events(user_id,device_id,app_version,platform,event_type,server_slug,release_version,message,metadata,ip_address,created_at)
         VALUES(?,?,?,?,?,?,?,?,?,?,NOW())'
    )->execute([
        (int) $user['id'], $deviceId, $appVersion, $platform, $event,
        $serverSlug !== '' ? $serverSlug : null,
        $releaseVersion !== '' ? $releaseVersion : null,
        $message !== '' ? $message : null,
        $jsonMetadata,
        client_ip(),
    ]);
} catch (Throwable $exception) {
    error_log('Launcher telemetry [' . request_id() . ']: ' . $exception->getMessage());
    // Телеметрия не должна блокировать работу лаунчера.
}
json_success([]);
