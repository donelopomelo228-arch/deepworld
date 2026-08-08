<?php
declare(strict_types=1);

function support_categories(): array
{
    return [
        'account' => 'Аккаунт и авторизация',
        'launcher' => 'Лаунчер и установка',
        'server' => 'Игровой сервер',
        'payment' => 'Платежи и покупки',
        'report' => 'Жалоба или нарушение',
        'bug' => 'Ошибка сайта или лаунчера',
        'other' => 'Другое',
    ];
}

function support_status_labels(): array
{
    return [
        'open' => 'Открыт',
        'in_progress' => 'В работе',
        'answered' => 'Ответ получен',
        'closed' => 'Закрыт',
    ];
}

function support_priority_labels(): array
{
    return [
        'low' => 'Низкий',
        'normal' => 'Обычный',
        'high' => 'Высокий',
        'urgent' => 'Срочный',
    ];
}

function is_support_agent(): bool
{
    $role = (string) ($_SESSION['role'] ?? 'user');
    return function_exists('user_role_is_staff')
        ? user_role_is_staff($role)
        : in_array($role, ['support', 'moderator', 'admin', 'helper', 'head_moderator', 'curator', 'game_designer'], true);
}

function require_support_agent(): void
{
    require_auth();
    if (!is_support_agent()) {
        redirect('/index.php');
    }
}

function require_support_agent_api(): void
{
    require_auth_api();
    if (!is_support_agent()) {
        json_error('Доступ разрешён только сотрудникам поддержки.', 403);
    }
}

function support_ticket_number(int $id): string
{
    return 'DW-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
}

function support_guest_token_hash(string $token): string
{
    return hash('sha256', trim($token));
}

function support_request_payload(): array
{
    return request_data();
}

function support_request_guest_token(array $payload = []): string
{
    $header = trim((string)($_SERVER['HTTP_X_SUPPORT_TOKEN'] ?? ''));
    if ($header !== '') return $header;
    return trim((string)($payload['guest_token'] ?? $_GET['guest_token'] ?? ''));
}

function support_ticket_by_access(int $ticketId, string $guestToken = '', bool $agentAccess = false): ?array
{
    if ($ticketId < 1 || !db_table_exists('support_tickets')) return null;

    $stmt = db()->prepare('SELECT t.*, u.username, a.username AS assigned_username FROM support_tickets t LEFT JOIN users u ON u.id=t.user_id LEFT JOIN users a ON a.id=t.assigned_to WHERE t.id=? LIMIT 1');
    $stmt->execute([$ticketId]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$ticket) return null;

    if ($agentAccess && is_support_agent()) return $ticket;
    if (is_authenticated() && (int)($ticket['user_id'] ?? 0) === (int)current_user_id()) return $ticket;
    if ($guestToken !== '' && !empty($ticket['guest_token_hash']) && hash_equals((string)$ticket['guest_token_hash'], support_guest_token_hash($guestToken))) return $ticket;
    return null;
}

function support_ticket_messages(int $ticketId): array
{
    if (!db_table_exists('support_messages')) return [];
    $stmt = db()->prepare('SELECT m.*, u.username FROM support_messages m LEFT JOIN users u ON u.id=m.sender_id WHERE m.ticket_id=? ORDER BY m.id ASC LIMIT 500');
    $stmt->execute([$ticketId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function support_add_message(int $ticketId, string $senderType, ?int $senderId, string $message): int
{
    $message = trim($message);
    if ($message === '') throw new RuntimeException('Сообщение не может быть пустым.');
    if (mb_strlen($message) > 5000) throw new RuntimeException('Сообщение слишком длинное.');

    $stmt = db()->prepare('INSERT INTO support_messages(ticket_id,sender_type,sender_id,message,created_at) VALUES(?,?,?,?,NOW())');
    $stmt->execute([$ticketId, $senderType, $senderId, $message]);
    $messageId = (int)db()->lastInsertId();

    $agentMessage = $senderType === 'agent';
    if ($senderType === 'system') {
        db()->prepare('UPDATE support_tickets SET last_message_at=NOW(),updated_at=NOW() WHERE id=?')->execute([$ticketId]);
    } else {
        $status = $agentMessage ? 'answered' : 'open';
        $sql = 'UPDATE support_tickets SET status=?, last_message_at=NOW(), updated_at=NOW(), unread_user=unread_user+?, unread_agent=unread_agent+? WHERE id=?';
        db()->prepare($sql)->execute([$status, $agentMessage ? 1 : 0, $agentMessage ? 0 : 1, $ticketId]);
    }
    return $messageId;
}

/** @return array{ticket:array,guest_token:string} */
function support_create_ticket(array $input, string $source = 'widget'): array
{
    if (!db_table_exists('support_tickets') || !db_table_exists('support_messages')) {
        throw new RuntimeException('Модуль поддержки ещё не установлен. Обновите структуру базы данных.');
    }

    $categories = support_categories();
    $subject = trim((string)($input['subject'] ?? ''));
    $message = trim((string)($input['message'] ?? ''));
    $category = (string)($input['category'] ?? 'other');
    $name = trim((string)($input['name'] ?? ($_SESSION['username'] ?? '')));
    $email = trim((string)($input['email'] ?? ($_SESSION['email'] ?? '')));

    if (!isset($categories[$category])) $category = 'other';
    if (mb_strlen($subject) < 4 || mb_strlen($subject) > 150) throw new RuntimeException('Тема должна содержать от 4 до 150 символов.');
    if (mb_strlen($message) < 3 || mb_strlen($message) > 5000) throw new RuntimeException('Сообщение должно содержать от 3 до 5000 символов.');
    if (!is_authenticated() && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Укажите корректный email.');
    if (!is_authenticated() && (mb_strlen($name) < 2 || mb_strlen($name) > 80)) throw new RuntimeException('Укажите имя от 2 до 80 символов.');

    $guestToken = is_authenticated() ? '' : bin2hex(random_bytes(24));
    $guestHash = $guestToken !== '' ? support_guest_token_hash($guestToken) : null;
    $userId = current_user_id();
    if (is_authenticated()) {
        $name = (string)($_SESSION['username'] ?? $name);
        $email = (string)($_SESSION['email'] ?? $email);
    }

    db()->beginTransaction();
    try {
        $stmt = db()->prepare("INSERT INTO support_tickets(user_id,email,guest_name,guest_token_hash,subject,category,message,status,priority,source,last_message_at,unread_agent) VALUES(?,?,?,?,?,? ,?,'open','normal',?,NOW(),1)");
        $stmt->execute([$userId, $email, $name !== '' ? $name : null, $guestHash, $subject, $category, $message, $source]);
        $ticketId = (int)db()->lastInsertId();
        $senderType = is_authenticated() ? 'user' : 'guest';
        db()->prepare('INSERT INTO support_messages(ticket_id,sender_type,sender_id,message,created_at) VALUES(?,?,?,?,NOW())')->execute([$ticketId, $senderType, $userId, $message]);
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        throw $e;
    }

    $ticket = support_ticket_by_access($ticketId, $guestToken, false);
    if (!$ticket) {
        $stmt = db()->prepare('SELECT * FROM support_tickets WHERE id=?');
        $stmt->execute([$ticketId]);
        $ticket = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    return ['ticket' => $ticket, 'guest_token' => $guestToken];
}

function support_serialize_ticket(array $ticket, bool $withMessages = true): array
{
    $status = (string)($ticket['status'] ?? 'open');
    $categories = support_categories();
    $result = [
        'id' => (int)$ticket['id'],
        'number' => support_ticket_number((int)$ticket['id']),
        'subject' => (string)($ticket['subject'] ?? ''),
        'category' => (string)($ticket['category'] ?? 'other'),
        'category_label' => $categories[$ticket['category'] ?? 'other'] ?? 'Другое',
        'status' => $status,
        'status_label' => support_status_labels()[$status] ?? $status,
        'priority' => (string)($ticket['priority'] ?? 'normal'),
        'assigned_to' => isset($ticket['assigned_to']) ? (int)$ticket['assigned_to'] : null,
        'assigned_username' => (string)($ticket['assigned_username'] ?? ''),
        'created_at' => (string)($ticket['created_at'] ?? ''),
        'updated_at' => (string)($ticket['updated_at'] ?? ''),
        'closed_at' => (string)($ticket['closed_at'] ?? ''),
        'unread_user' => (int)($ticket['unread_user'] ?? 0),
        'unread_agent' => (int)($ticket['unread_agent'] ?? 0),
    ];
    if ($withMessages) {
        $requesterName = (string)($ticket['username'] ?? $ticket['guest_name'] ?? $ticket['email'] ?? 'Игрок');
        $result['messages'] = array_map(static function(array $message) use ($requesterName): array {
            $senderType = (string)($message['sender_type'] ?? 'user');
            $senderName = match ($senderType) {
                'agent' => ((string)($message['username'] ?? '') ?: 'Команда поддержки'),
                'system' => 'DeepWorld',
                default => $requesterName !== '' ? $requesterName : 'Игрок',
            };
            return [
                'id' => (int)$message['id'],
                'sender_type' => $senderType,
                'sender_name' => $senderName,
                'message' => (string)($message['message'] ?? ''),
                'created_at' => (string)($message['created_at'] ?? ''),
            ];
        }, support_ticket_messages((int)$ticket['id']));
    }
    return $result;
}
function support_serialize_agent_ticket(array $ticket): array
{
    $data = support_serialize_ticket($ticket, true);
    $data['requester'] = (string)($ticket['username'] ?? $ticket['guest_name'] ?? $ticket['email'] ?? 'Гость');
    $data['email'] = (string)($ticket['email'] ?? '');
    $data['source'] = (string)($ticket['source'] ?? 'page');
    $data['user_id'] = isset($ticket['user_id']) ? (int)$ticket['user_id'] : null;
    return $data;
}

