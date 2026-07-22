<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/support.php');

header('Cache-Control: no-store');

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$payload = support_request_payload();
$action = trim((string)($payload['action'] ?? $_GET['action'] ?? 'bootstrap'));
$guestToken = support_request_guest_token($payload);
$ticketId = max(0, (int)($payload['ticket_id'] ?? $_GET['ticket_id'] ?? 0));

if (!db_table_exists('support_tickets') || !db_table_exists('support_messages')) {
    json_error('Модуль поддержки ещё не установлен. Обновите структуру базы данных.', 503);
}

if ($method === 'GET') {
    if ($action === 'agent_list') {
        require_support_agent_api();
        $status = trim((string)($_GET['status'] ?? ''));
        $search = trim((string)($_GET['search'] ?? ''));
        $where = [];
        $params = [];
        if ($status !== '' && isset(support_status_labels()[$status])) {
            $where[] = 't.status=?';
            $params[] = $status;
        }
        if ($search !== '') {
            $where[] = '(t.subject LIKE ? OR t.email LIKE ? OR t.guest_name LIKE ? OR u.username LIKE ?)';
            $term = '%' . $search . '%';
            array_push($params, $term, $term, $term, $term);
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $sql = "SELECT t.*,u.username,a.username AS assigned_username,
                (SELECT message FROM support_messages sm WHERE sm.ticket_id=t.id ORDER BY sm.id DESC LIMIT 1) AS last_message
                FROM support_tickets t
                LEFT JOIN users u ON u.id=t.user_id
                LEFT JOIN users a ON a.id=t.assigned_to
                {$whereSql}
                ORDER BY FIELD(t.status,'open','in_progress','answered','closed'),
                         FIELD(t.priority,'urgent','high','normal','low'),
                         COALESCE(t.last_message_at,t.updated_at,t.created_at) DESC LIMIT 200";
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $tickets = array_map(static function(array $ticket): array {
            $data = support_serialize_ticket($ticket, false);
            $data['requester'] = (string)($ticket['username'] ?? $ticket['guest_name'] ?? $ticket['email'] ?? 'Гость');
            $data['email'] = (string)($ticket['email'] ?? '');
            $data['last_message'] = (string)($ticket['last_message'] ?? $ticket['message'] ?? '');
            return $data;
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));
        json_success(['tickets' => $tickets]);
    }

    if ($action === 'agent_ticket') {
        require_support_agent_api();
        $ticket = support_ticket_by_access($ticketId, '', true);
        if (!$ticket) json_error('Обращение не найдено.', 404);
        db()->prepare('UPDATE support_tickets SET unread_agent=0 WHERE id=?')->execute([$ticketId]);
        json_success(['ticket' => support_serialize_agent_ticket($ticket)]);
    }

    if ($action === 'list') {
        if (!is_authenticated()) {
            if ($ticketId < 1 || $guestToken === '') json_success(['tickets' => []]);
            $ticket = support_ticket_by_access($ticketId, $guestToken);
            json_success(['tickets' => $ticket ? [support_serialize_ticket($ticket, false)] : []]);
        }
        $stmt = db()->prepare('SELECT t.*,a.username AS assigned_username FROM support_tickets t LEFT JOIN users a ON a.id=t.assigned_to WHERE t.user_id=? ORDER BY COALESCE(t.last_message_at,t.updated_at,t.created_at) DESC LIMIT 30');
        $stmt->execute([current_user_id()]);
        $tickets = array_map(static fn(array $ticket): array => support_serialize_ticket($ticket, false), $stmt->fetchAll(PDO::FETCH_ASSOC));
        json_success(['tickets' => $tickets]);
    }

    // bootstrap/ticket: возвращаем активный диалог.
    $ticket = null;
    if ($ticketId > 0) {
        $ticket = support_ticket_by_access($ticketId, $guestToken);
    } elseif (is_authenticated()) {
        $stmt = db()->prepare("SELECT t.*,a.username AS assigned_username FROM support_tickets t LEFT JOIN users a ON a.id=t.assigned_to WHERE t.user_id=? ORDER BY FIELD(t.status,'open','in_progress','answered','closed'), COALESCE(t.last_message_at,t.updated_at,t.created_at) DESC LIMIT 1");
        $stmt->execute([current_user_id()]);
        $ticket = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    if ($ticket) {
        db()->prepare('UPDATE support_tickets SET unread_user=0 WHERE id=?')->execute([(int)$ticket['id']]);
    }
    json_success([
        'ticket' => $ticket ? support_serialize_ticket($ticket, true) : null,
        'authenticated' => is_authenticated(),
        'agent' => is_support_agent(),
        'categories' => support_categories(),
    ]);
}

if ($method !== 'POST') {
    json_error('Метод не поддерживается.', 405);
}
verify_csrf_or_fail();

if ($action === 'create') {
    $subjectKey = is_authenticated() ? 'user:' . (int) current_user_id() : 'guest:' . client_ip();
    $limit = rate_limit_consume('support.create', $subjectKey, 5, 3600, 3600);
    if (!$limit['allowed']) json_error(rate_limit_message($limit['retry_after']), 429);
    try {
        $created = support_create_ticket($payload, 'widget');
        json_success([
            'ticket' => support_serialize_ticket($created['ticket'], true),
            'guest_token' => $created['guest_token'],
        ], 'Обращение создано.', 201);
    } catch (Throwable $e) {
        error_log('Support widget create: ' . $e->getMessage());
        json_error($e instanceof RuntimeException ? $e->getMessage() : 'Не удалось создать обращение.', 422);
    }
}

if ($action === 'reply') {
    $ticket = support_ticket_by_access($ticketId, $guestToken);
    if (!$ticket) json_error('Обращение не найдено или доступ к нему потерян.', 404);
    if ((string)($ticket['status'] ?? '') === 'closed') json_error('Обращение закрыто. Создайте новое, если вопрос ещё актуален.', 409);
    $subjectKey = is_authenticated() ? 'user:' . (int) current_user_id() : 'ticket:' . $ticketId . ':' . client_ip();
    $limit = rate_limit_consume('support.reply', $subjectKey, 20, 300, 300);
    if (!$limit['allowed']) json_error(rate_limit_message($limit['retry_after']), 429);
    try {
        support_add_message($ticketId, is_authenticated() ? 'user' : 'guest', current_user_id(), (string)($payload['message'] ?? ''));
        $ticket = support_ticket_by_access($ticketId, $guestToken);
        json_success(['ticket' => support_serialize_ticket($ticket ?: [], true)], 'Сообщение отправлено.');
    } catch (Throwable $e) {
        json_error($e instanceof RuntimeException ? $e->getMessage() : 'Не удалось отправить сообщение.', 422);
    }
}

if ($action === 'close') {
    $ticket = support_ticket_by_access($ticketId, $guestToken);
    if (!$ticket) json_error('Обращение не найдено.', 404);
    db()->prepare("UPDATE support_tickets SET status='closed',closed_at=NOW(),updated_at=NOW() WHERE id=?")->execute([$ticketId]);
    try { support_add_message($ticketId, 'system', null, 'Обращение закрыто пользователем.'); } catch (Throwable $ignored) {}
    $ticket = support_ticket_by_access($ticketId, $guestToken);
    json_success(['ticket' => support_serialize_ticket($ticket ?: [], true)], 'Обращение закрыто.');
}

if ($action === 'agent_reply') {
    require_support_agent_api();
    $ticket = support_ticket_by_access($ticketId, '', true);
    if (!$ticket) json_error('Обращение не найдено.', 404);
    try {
        if (empty($ticket['assigned_to'])) {
            db()->prepare('UPDATE support_tickets SET assigned_to=?,status=\'in_progress\' WHERE id=?')->execute([current_user_id(), $ticketId]);
        }
        $messageId = support_add_message($ticketId, 'agent', current_user_id(), (string)($payload['message'] ?? ''));
        if (!empty($ticket['user_id'])) {
            notification_user(
                (int)$ticket['user_id'],
                'support',
                'Новый ответ поддержки',
                'Сотрудник поддержки ответил на обращение ' . support_ticket_number($ticketId) . ': ' . (string)($ticket['subject'] ?? ''),
                '/pages/support.php?ticket=' . $ticketId,
                'fa-headset',
                'high',
                null,
                'support-reply-' . $messageId,
                current_user_id()
            );
        }
        $ticket = support_ticket_by_access($ticketId, '', true);
        json_success(['ticket' => support_serialize_agent_ticket($ticket ?: [])], 'Ответ отправлен.');
    } catch (Throwable $e) {
        json_error($e instanceof RuntimeException ? $e->getMessage() : 'Не удалось отправить ответ.', 422);
    }
}

if ($action === 'agent_update') {
    require_support_agent_api();
    $ticket = support_ticket_by_access($ticketId, '', true);
    if (!$ticket) json_error('Обращение не найдено.', 404);
    $status = (string)($payload['status'] ?? $ticket['status'] ?? 'open');
    $priority = (string)($payload['priority'] ?? $ticket['priority'] ?? 'normal');
    $assignedTo = isset($payload['assigned_to']) ? max(0, (int)$payload['assigned_to']) : (int)($ticket['assigned_to'] ?? 0);
    if (!isset(support_status_labels()[$status])) $status = 'open';
    if (!isset(support_priority_labels()[$priority])) $priority = 'normal';
    db()->prepare('UPDATE support_tickets SET status=?,priority=?,assigned_to=?,closed_at=CASE WHEN ?=\'closed\' THEN COALESCE(closed_at,NOW()) ELSE NULL END,updated_at=NOW() WHERE id=?')->execute([$status,$priority,$assignedTo ?: null,$status,$ticketId]);
    $ticket = support_ticket_by_access($ticketId, '', true);
    json_success(['ticket' => support_serialize_agent_ticket($ticket ?: [])], 'Обращение обновлено.');
}

json_error('Неизвестное действие.', 400);
