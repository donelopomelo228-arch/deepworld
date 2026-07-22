<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/bootstrap.php';
require_auth_api();

function session_device_name(string $userAgent): string
{
    $browser = str_contains($userAgent, 'Edg/') ? 'Microsoft Edge'
        : (str_contains($userAgent, 'OPR/') ? 'Opera'
        : (str_contains($userAgent, 'Firefox/') ? 'Firefox'
        : (str_contains($userAgent, 'Chrome/') ? 'Chrome'
        : (str_contains($userAgent, 'Safari/') ? 'Safari' : 'Браузер'))));
    $system = str_contains($userAgent, 'Windows') ? 'Windows'
        : (str_contains($userAgent, 'Android') ? 'Android'
        : ((str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad')) ? 'iOS'
        : (str_contains($userAgent, 'Mac OS') ? 'macOS'
        : (str_contains($userAgent, 'Linux') ? 'Linux' : 'устройство'))));
    return $browser . ' · ' . $system;
}

$userId = (int) current_user_id();
$sessions = [];
$currentHash = !empty($_COOKIE['remember_token']) ? hash_token((string) $_COOKIE['remember_token']) : '';
$hasCurrent = false;

try {
    if (db_table_exists('user_sessions')) {
        $stmt = db()->prepare('SELECT id,session_token,ip_address,user_agent,created_at,last_activity,expires_at FROM user_sessions WHERE user_id=? AND expires_at>NOW() ORDER BY last_activity DESC,id DESC LIMIT 30');
        $stmt->execute([$userId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $isCurrent = $currentHash !== '' && hash_equals($currentHash, (string) $row['session_token']);
            $hasCurrent = $hasCurrent || $isCurrent;
            $userAgent = (string) ($row['user_agent'] ?? '');
            $sessions[] = [
                'id' => (int) $row['id'],
                'ip_address' => (string) ($row['ip_address'] ?? ''),
                'user_agent' => $userAgent,
                'device' => session_device_name($userAgent),
                'created_at' => (string) ($row['created_at'] ?? ''),
                'last_activity' => (string) ($row['last_activity'] ?? ''),
                'expires_at' => (string) ($row['expires_at'] ?? ''),
                'is_current' => $isCurrent,
                'is_persistent' => true,
            ];
        }
    }
} catch (Throwable $exception) {
    error_log('Sessions API [' . request_id() . ']: ' . $exception->getMessage());
}

if (!$hasCurrent) {
    $userAgent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    array_unshift($sessions, [
        'id' => 0,
        'ip_address' => client_ip(),
        'user_agent' => $userAgent,
        'device' => session_device_name($userAgent),
        'created_at' => '',
        'last_activity' => 'Сейчас',
        'expires_at' => 'До закрытия браузера',
        'is_current' => true,
        'is_persistent' => false,
    ]);
}

json_success(['sessions' => $sessions], 'Сессии загружены');
