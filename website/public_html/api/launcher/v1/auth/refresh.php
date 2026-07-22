<?php
declare(strict_types=1);
require_once dirname(__DIR__, 4) . '/config/bootstrap.php';
require_post();
$data = request_json();
try {
    $result = launcher_refresh_token_pair((string) ($data['refresh_token'] ?? ''), [
        'device_id' => $data['device_id'] ?? '',
        'device_name' => $data['device_name'] ?? 'DeepWorld Launcher',
        'platform' => $data['platform'] ?? 'unknown',
        'app_version' => $data['app_version'] ?? 'development',
    ]);
    json_success($result, 'Сессия обновлена.');
} catch (InvalidArgumentException|RuntimeException $exception) {
    json_error($exception->getMessage(), 401, ['code' => 'refresh_failed']);
} catch (Throwable $exception) {
    error_log('Launcher refresh [' . request_id() . ']: ' . $exception->getMessage());
    json_error('Не удалось обновить сессию.', 500, ['request_id' => request_id()]);
}
