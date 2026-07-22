<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';

$platform = strtolower((string) ($_GET['platform'] ?? 'windows'));
$files = [
    'windows' => ['name' => 'DeepWorld-Launcher-Windows.exe', 'type' => 'application/vnd.microsoft.portable-executable'],
    'macos' => ['name' => 'DeepWorld-Launcher-macOS.dmg', 'type' => 'application/x-apple-diskimage'],
    'linux' => ['name' => 'DeepWorld-Launcher-Linux.AppImage', 'type' => 'application/octet-stream'],
];
if (!isset($files[$platform])) $platform = 'windows';

$limit = rate_limit_consume('launcher.download', client_ip(), 30, 600, 600);
if (!$limit['allowed']) {
    http_response_code(429);
    header('Retry-After: ' . $limit['retry_after']);
    exit(rate_limit_message($limit['retry_after']));
}

$download = $files[$platform];
$file = app_path('downloads/' . $download['name']);
if (!is_file($file) || !is_readable($file)) redirect('/pages/launcher.php?unavailable=1');

try {
    if (db_table_exists('download_logs')) {
        db()->prepare('INSERT INTO download_logs(user_id,platform,version,ip_address,created_at) VALUES(?,?,\'current\',?,NOW())')
            ->execute([current_user_id(), $platform, client_ip()]);
    }
} catch (Throwable $exception) {
    error_log('Download log: ' . $exception->getMessage());
}

while (ob_get_level() > 0) ob_end_clean();
header('Content-Type: ' . $download['type']);
header('Content-Length: ' . filesize($file));
header('Content-Disposition: attachment; filename="' . basename($file) . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($file);
exit;
