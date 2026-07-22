<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_auth_api();

if (!notifications_available()) {
    json_error('Центр уведомлений ещё не установлен. Обновите структуру базы данных.', 503);
}

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$userId = (int)current_user_id();

if ($method === 'GET') {
    $action = trim((string)($_GET['action'] ?? 'list'));
    if ($action === 'count') {
        json_success(['unread_count' => notification_unread_count($userId)]);
    }

    $limit = max(1, min(100, (int)($_GET['limit'] ?? 30)));
    $unreadOnly = (string)($_GET['unread'] ?? '') === '1';
    $type = trim((string)($_GET['type'] ?? ''));
    if ($type === '') {
        $type = null;
    }

    json_success([
        'notifications' => notification_list_for_user($userId, $limit, $unreadOnly, $type),
        'unread_count' => notification_unread_count($userId),
        'types' => notification_type_config(),
    ]);
}

if ($method !== 'POST') {
    json_error('Метод не поддерживается.', 405);
}

verify_csrf_or_fail();
$payload = $_POST;
$contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
if (str_contains($contentType, 'application/json')) {
    $decoded = json_decode((string)file_get_contents('php://input'), true);
    if (is_array($decoded)) {
        $payload = array_merge($payload, $decoded);
    }
}

$action = trim((string)($payload['action'] ?? 'mark_read'));
if ($action === 'mark_all') {
    $updated = notification_mark_all_read($userId);
    json_success([
        'updated' => $updated,
        'unread_count' => notification_unread_count($userId),
    ], 'Все уведомления отмечены прочитанными.');
}

if ($action === 'mark_read') {
    $notificationId = max(0, (int)($payload['notification_id'] ?? 0));
    if ($notificationId < 1 || !notification_mark_read($notificationId, $userId)) {
        json_error('Уведомление не найдено.', 404);
    }
    json_success(['unread_count' => notification_unread_count($userId)], 'Уведомление прочитано.');
}

json_error('Неизвестное действие.', 400);
