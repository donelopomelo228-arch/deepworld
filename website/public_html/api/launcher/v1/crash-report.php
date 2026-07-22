<?php
declare(strict_types=1);
require_once dirname(__DIR__, 3) . '/config/bootstrap.php';
require_post();
$user = launcher_require_access_user();
$data = request_json();
if (!db_table_exists('launcher_crash_reports')) json_error('База данных лаунчера не обновлена.', 503);
$title = mb_substr(trim((string) ($data['title'] ?? 'Ошибка запуска')), 0, 180);
$message = mb_substr(trim((string) ($data['message'] ?? '')), 0, 2000);
$logText = mb_substr((string) ($data['log'] ?? ''), 0, 500000);
$metadata = is_array($data['metadata'] ?? null) ? $data['metadata'] : [];
$stmt = db()->prepare(
    'INSERT INTO launcher_crash_reports(user_id,device_id,app_version,server_slug,report_type,title,message,log_text,metadata,created_at)
     VALUES(?,?,?,?,?,?,?,?,?,NOW())'
);
$stmt->execute([
    (int) $user['id'],
    mb_substr((string) ($data['device_id'] ?? ''), 0, 100),
    mb_substr((string) ($data['app_version'] ?? ''), 0, 50),
    mb_substr((string) ($data['server_slug'] ?? ''), 0, 100),
    mb_substr((string) ($data['type'] ?? 'crash'), 0, 40),
    $title !== '' ? $title : 'Ошибка запуска',
    $message,
    $logText,
    json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
]);
json_success(['report_id' => (int) db()->lastInsertId()], 'Отчёт отправлен.');
