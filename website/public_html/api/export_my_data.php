<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_auth();

$userId = (int) current_user_id();
$stmt = db()->prepare('SELECT id,username,email,role,status,bio,avatar,skin,balance,created_at,updated_at,last_login FROM users WHERE id=? LIMIT 1');
$stmt->execute([$userId]);
$account = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
$data = [
    'format_version' => 2,
    'exported_at' => date(DATE_ATOM),
    'account' => $account,
    'activity' => [],
    'sessions' => [],
    'support_tickets' => [],
    'forum_link' => null,
];

try {
    if (db_table_exists('user_activity')) {
        $stmt = db()->prepare('SELECT activity_type,description,ip_address,created_at FROM user_activity WHERE user_id=? ORDER BY created_at DESC LIMIT 500');
        $stmt->execute([$userId]); $data['activity'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    if (db_table_exists('user_sessions')) {
        $stmt = db()->prepare('SELECT ip_address,user_agent,created_at,last_activity,expires_at FROM user_sessions WHERE user_id=? ORDER BY created_at DESC');
        $stmt->execute([$userId]); $data['sessions'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    if (db_table_exists('support_tickets')) {
        $stmt = db()->prepare('SELECT id,subject,category,status,priority,source,created_at,updated_at,closed_at FROM support_tickets WHERE user_id=? ORDER BY id DESC LIMIT 200');
        $stmt->execute([$userId]); $data['support_tickets'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    if (db_table_exists('forum_account_links')) {
        $stmt = db()->prepare('SELECT forum_member_id,forum_name,forum_email,scopes,last_synced_at,created_at FROM forum_account_links WHERE user_id=? LIMIT 1');
        $stmt->execute([$userId]); $data['forum_link'] = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
} catch (Throwable $exception) {
    error_log('Data export [' . request_id() . ']: ' . $exception->getMessage());
}

header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="deepworld-data-' . date('Y-m-d') . '.json"');
header('Cache-Control: no-store, private');
echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
