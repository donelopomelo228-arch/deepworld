<?php
declare(strict_types=1);

/**
 * Cron / worker endpoint for Invision Community sync + webhook processing.
 *
 * Auth (any one):
 *   X-DeepWorld-Worker-Key: <FORUM_WORKER_SECRET>
 *   Authorization: Bearer <FORUM_WORKER_SECRET>
 *   ?key=<FORUM_WORKER_SECRET>
 *
 * Example cron (every minute):
 *   curl -fsS -H "X-DeepWorld-Worker-Key: $SECRET" \
 *     "https://deepworld.site/api/forum_worker.php"
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/forum.php');

header('Content-Type: application/json; charset=utf-8');

if (!forum_worker_secret_configured()) {
    json_error('FORUM_WORKER_SECRET не задан.', 503);
}

if (!forum_worker_authorize_request()) {
    json_error('Недействительный ключ worker.', 401);
}

$syncLimit = max(1, min(100, (int) ($_GET['sync_limit'] ?? $_POST['sync_limit'] ?? 20)));
$webhookLimit = max(1, min(200, (int) ($_GET['webhook_limit'] ?? $_POST['webhook_limit'] ?? 50)));

try {
    $result = forum_worker_run($syncLimit, $webhookLimit);
    json_success([
        'sync' => $result['sync'],
        'webhooks' => $result['webhooks'],
        'queues' => forum_queue_stats(),
        'server_time' => gmdate('c'),
    ], 'Forum worker completed');
} catch (Throwable $exception) {
    error_log('Forum worker [' . request_id() . ']: ' . $exception->getMessage());
    json_error('Worker завершился с ошибкой.', 500);
}
