<?php
declare(strict_types=1);

/**
 * Центр уведомлений DeepWorld.
 * Поддерживает персональные уведомления и общие объявления.
 */

function notification_type_config(): array
{
    return [
        'system' => ['label' => 'Система', 'icon' => 'fa-bell'],
        'support' => ['label' => 'Поддержка', 'icon' => 'fa-headset'],
        'news' => ['label' => 'Новости', 'icon' => 'fa-newspaper'],
        'maintenance' => ['label' => 'Технические работы', 'icon' => 'fa-screwdriver-wrench'],
        'server' => ['label' => 'Серверы', 'icon' => 'fa-server'],
        'purchase' => ['label' => 'Покупки', 'icon' => 'fa-gem'],
        'launcher' => ['label' => 'Лаунчер', 'icon' => 'fa-download'],
        'security' => ['label' => 'Безопасность', 'icon' => 'fa-shield-halved'],
        'event' => ['label' => 'События', 'icon' => 'fa-calendar-star'],
    ];
}

function notification_priority_labels(): array
{
    return [
        'low' => 'Низкий',
        'normal' => 'Обычный',
        'high' => 'Важный',
        'urgent' => 'Срочный',
    ];
}

function notifications_available(): bool
{
    return db_table_exists('notifications') && db_table_exists('notification_reads');
}

function notification_safe_url(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }

    if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
        return mb_substr($url, 0, 500);
    }

    return '';
}

function notification_safe_icon(string $icon, string $type = 'system'): string
{
    $icon = trim($icon);
    if (preg_match('/^fa-[a-z0-9-]{2,50}$/', $icon)) {
        return $icon;
    }

    $types = notification_type_config();
    return (string)($types[$type]['icon'] ?? 'fa-bell');
}

/**
 * @return int ID уведомления или 0, если модуль ещё не установлен/дубликат уже существует.
 */
function notification_create(
    ?int $userId,
    string $type,
    string $title,
    string $message,
    string $url = '',
    string $icon = '',
    string $priority = 'normal',
    ?string $expiresAt = null,
    ?string $dedupeKey = null,
    ?int $createdBy = null
): int {
    if (!notifications_available()) {
        return 0;
    }

    $types = notification_type_config();
    if (!isset($types[$type])) {
        $type = 'system';
    }
    if (!isset(notification_priority_labels()[$priority])) {
        $priority = 'normal';
    }

    $title = trim($title);
    $message = trim($message);
    if ($title === '' || $message === '') {
        return 0;
    }

    $title = mb_substr($title, 0, 180);
    $message = mb_substr($message, 0, 5000);
    $url = notification_safe_url($url);
    $icon = notification_safe_icon($icon, $type);
    $dedupeKey = $dedupeKey !== null && trim($dedupeKey) !== '' ? mb_substr(trim($dedupeKey), 0, 190) : null;

    $sql = $dedupeKey !== null
        ? 'INSERT IGNORE INTO notifications(user_id,type,title,message,url,icon,priority,created_by,expires_at,dedupe_key,created_at) VALUES(?,?,?,?,?,?,?,?,?,?,NOW())'
        : 'INSERT INTO notifications(user_id,type,title,message,url,icon,priority,created_by,expires_at,dedupe_key,created_at) VALUES(?,?,?,?,?,?,?,?,?,?,NOW())';

    $stmt = db()->prepare($sql);
    $stmt->execute([
        $userId !== null && $userId > 0 ? $userId : null,
        $type,
        $title,
        $message,
        $url !== '' ? $url : null,
        $icon,
        $priority,
        $createdBy !== null && $createdBy > 0 ? $createdBy : null,
        $expiresAt,
        $dedupeKey,
    ]);

    return $stmt->rowCount() > 0 ? (int)db()->lastInsertId() : 0;
}

function notification_user(
    int $userId,
    string $type,
    string $title,
    string $message,
    string $url = '',
    string $icon = '',
    string $priority = 'normal',
    ?string $expiresAt = null,
    ?string $dedupeKey = null,
    ?int $createdBy = null
): int {
    if ($userId < 1) {
        return 0;
    }
    return notification_create($userId, $type, $title, $message, $url, $icon, $priority, $expiresAt, $dedupeKey, $createdBy);
}

function notification_broadcast(
    string $type,
    string $title,
    string $message,
    string $url = '',
    string $icon = '',
    string $priority = 'normal',
    ?string $expiresAt = null,
    ?string $dedupeKey = null,
    ?int $createdBy = null
): int {
    return notification_create(null, $type, $title, $message, $url, $icon, $priority, $expiresAt, $dedupeKey, $createdBy);
}

function notification_serialize(array $row): array
{
    $type = (string)($row['type'] ?? 'system');
    $types = notification_type_config();
    $readAt = (string)($row['effective_read_at'] ?? $row['read_at'] ?? '');

    return [
        'id' => (int)($row['id'] ?? 0),
        'type' => $type,
        'type_label' => (string)($types[$type]['label'] ?? 'Система'),
        'title' => (string)($row['title'] ?? ''),
        'message' => (string)($row['message'] ?? ''),
        'url' => notification_safe_url((string)($row['url'] ?? '')),
        'icon' => notification_safe_icon((string)($row['icon'] ?? ''), $type),
        'priority' => (string)($row['priority'] ?? 'normal'),
        'created_at' => (string)($row['created_at'] ?? ''),
        'expires_at' => (string)($row['expires_at'] ?? ''),
        'is_read' => $readAt !== '',
        'is_broadcast' => empty($row['user_id']),
    ];
}

/** @return array<int,array<string,mixed>> */
function notification_list_for_user(int $userId, int $limit = 30, bool $unreadOnly = false, ?string $type = null): array
{
    if ($userId < 1 || !notifications_available()) {
        return [];
    }

    $limit = max(1, min(100, $limit));
    $params = [$userId, $userId];
    $where = [
        '(n.user_id = ? OR n.user_id IS NULL)',
        '(n.expires_at IS NULL OR n.expires_at > NOW())',
    ];

    if ($unreadOnly) {
        $where[] = '((n.user_id IS NULL AND nr.id IS NULL) OR (n.user_id = ? AND n.read_at IS NULL))';
        $params[] = $userId;
    }

    if ($type !== null && isset(notification_type_config()[$type])) {
        $where[] = 'n.type = ?';
        $params[] = $type;
    }

    $sql = 'SELECT n.*, CASE WHEN n.user_id IS NULL THEN nr.read_at ELSE n.read_at END AS effective_read_at
            FROM notifications n
            LEFT JOIN notification_reads nr ON nr.notification_id = n.id AND nr.user_id = ?
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY (CASE WHEN n.priority = \'urgent\' THEN 0 WHEN n.priority = \'high\' THEN 1 ELSE 2 END), n.id DESC
            LIMIT ' . $limit;

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return array_map('notification_serialize', $stmt->fetchAll(PDO::FETCH_ASSOC));
}

function notification_unread_count(int $userId): int
{
    if ($userId < 1 || !notifications_available()) {
        return 0;
    }

    $stmt = db()->prepare(
        'SELECT COUNT(*)
         FROM notifications n
         LEFT JOIN notification_reads nr ON nr.notification_id = n.id AND nr.user_id = ?
         WHERE (n.user_id = ? OR n.user_id IS NULL)
           AND (n.expires_at IS NULL OR n.expires_at > NOW())
           AND ((n.user_id IS NULL AND nr.id IS NULL) OR (n.user_id = ? AND n.read_at IS NULL))'
    );
    $stmt->execute([$userId, $userId, $userId]);
    return (int)$stmt->fetchColumn();
}

function notification_mark_read(int $notificationId, int $userId): bool
{
    if ($notificationId < 1 || $userId < 1 || !notifications_available()) {
        return false;
    }

    $stmt = db()->prepare('SELECT id,user_id FROM notifications WHERE id=? AND (user_id=? OR user_id IS NULL) AND (expires_at IS NULL OR expires_at>NOW()) LIMIT 1');
    $stmt->execute([$notificationId, $userId]);
    $notification = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$notification) {
        return false;
    }

    if (empty($notification['user_id'])) {
        $stmt = db()->prepare('INSERT INTO notification_reads(notification_id,user_id,read_at) VALUES(?,?,NOW()) ON DUPLICATE KEY UPDATE read_at=VALUES(read_at)');
        $stmt->execute([$notificationId, $userId]);
    } else {
        $stmt = db()->prepare('UPDATE notifications SET read_at=COALESCE(read_at,NOW()) WHERE id=? AND user_id=?');
        $stmt->execute([$notificationId, $userId]);
    }

    return true;
}

function notification_mark_all_read(int $userId): int
{
    if ($userId < 1 || !notifications_available()) {
        return 0;
    }

    $count = 0;
    $stmt = db()->prepare('UPDATE notifications SET read_at=COALESCE(read_at,NOW()) WHERE user_id=? AND read_at IS NULL AND (expires_at IS NULL OR expires_at>NOW())');
    $stmt->execute([$userId]);
    $count += $stmt->rowCount();

    $stmt = db()->prepare(
        'INSERT IGNORE INTO notification_reads(notification_id,user_id,read_at)
         SELECT id,?,NOW() FROM notifications
         WHERE user_id IS NULL AND (expires_at IS NULL OR expires_at>NOW())'
    );
    $stmt->execute([$userId]);
    $count += $stmt->rowCount();

    return $count;
}
