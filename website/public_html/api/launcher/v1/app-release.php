<?php
declare(strict_types=1);
require_once dirname(__DIR__, 3) . '/config/bootstrap.php';
require_method('GET');
$platform = strtolower(trim((string) ($_GET['platform'] ?? 'windows-x64')));
$channel = strtolower(trim((string) ($_GET['channel'] ?? 'stable')));
$currentVersion = trim((string) ($_GET['current_version'] ?? ''));
if (!launcher_platform_is_valid($platform) || !launcher_channel_is_valid($channel)) {
    json_error('Некорректные параметры платформы.', 422);
}
if (!db_table_exists('launcher_app_releases')) {
    json_success(['release' => null, 'update_available' => false]);
}
$stmt = db()->prepare(
    'SELECT * FROM launcher_app_releases WHERE platform=? AND channel=? AND is_published=1
     ORDER BY published_at DESC,id DESC LIMIT 1'
);
$stmt->execute([$platform, $channel]);
$release = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
if (!$release) json_success(['release' => null, 'update_available' => false]);
$updateAvailable = $currentVersion === '' || version_compare((string) $release['version'], $currentVersion, '>');
json_success([
    'update_available' => $updateAvailable,
    'release' => [
        'version' => (string) $release['version'],
        'channel' => (string) $release['channel'],
        'platform' => (string) $release['platform'],
        'title' => (string) $release['title'],
        'changelog' => (string) $release['changelog'],
        'download_url' => (string) $release['download_url'],
        'sha256' => (string) $release['sha256'],
        'size' => (int) $release['file_size'],
        'mandatory' => !empty($release['is_mandatory']),
        'minimum_supported_version' => (string) ($release['minimum_supported_version'] ?? ''),
        'published_at' => (string) $release['published_at'],
    ],
]);
