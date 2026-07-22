<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('config/forum.php');

require_post();
header('Content-Type: application/json; charset=utf-8');

$provided = request_header('X-DeepWorld-Webhook-Secret') ?? (string) ($_GET['secret'] ?? '');
if (FORUM_WEBHOOK_SECRET === '' || !secure_equals(FORUM_WEBHOOK_SECRET, $provided)) {
    json_error('Недействительная подпись webhook.', 401);
}

$raw = request_raw_body();
$payload = request_json();
$event = substr((string) ($payload['event'] ?? $payload['type'] ?? request_header('X-IPS-Event') ?? 'unknown'), 0, 100);
$externalId = substr((string) ($payload['id'] ?? $payload['eventId'] ?? ''), 0, 190);
$dedupeHash = hash('sha256', $event . "\n" . $raw);

try {
    if (!db_table_exists('forum_webhook_events')) {
        json_error('Таблица webhook ещё не создана.', 503);
    }

    $columns = ['event_type', 'external_id', 'payload', 'status', 'received_at', 'created_at'];
    $values = [$event, $externalId !== '' ? $externalId : null, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'received'];
    $placeholders = ['?', '?', '?', '?', 'NOW()', 'NOW()'];
    if (db_column_exists('forum_webhook_events', 'dedupe_hash')) {
        array_splice($columns, 3, 0, ['dedupe_hash']);
        array_splice($values, 3, 0, [$dedupeHash]);
        array_splice($placeholders, 3, 0, ['?']);
    }

    $sql = 'INSERT INTO forum_webhook_events(' . implode(',', $columns) . ') VALUES(' . implode(',', $placeholders) . ')';
    db()->prepare($sql)->execute($values);
    json_success([], 'Webhook принят');
} catch (PDOException $exception) {
    if ((string) $exception->getCode() === '23000') {
        json_success([], 'Повторный webhook уже был принят');
    }
    error_log('Forum webhook [' . request_id() . ']: ' . $exception->getMessage());
    json_error('Не удалось сохранить webhook.', 500);
} catch (Throwable $exception) {
    error_log('Forum webhook [' . request_id() . ']: ' . $exception->getMessage());
    json_error('Не удалось сохранить webhook.', 500);
}
