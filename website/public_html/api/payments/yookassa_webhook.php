<?php
declare(strict_types=1);

/**
 * YooKassa payment notifications (webhook).
 * Configure in YooKassa cabinet:
 *   URL: https://deepworld.site/api/payments/yookassa_webhook.php
 *   Events: payment.succeeded, payment.canceled, payment.waiting_for_capture
 */
require_once __DIR__ . '/../../config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'method_not_allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$payload = is_string($raw) ? json_decode($raw, true) : null;
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'invalid_json']);
    exit;
}

$event = (string) ($payload['event'] ?? '');
$object = is_array($payload['object'] ?? null) ? $payload['object'] : [];
$paymentId = trim((string) ($object['id'] ?? ''));
$status = trim((string) ($object['status'] ?? ''));

deepworld_donation_log_webhook($paymentId !== '' ? $paymentId : null, $status !== '' ? $status : $event, $payload);

try {
    if ($paymentId === '') {
        throw new RuntimeException('payment id missing');
    }

    // Verify with YooKassa API (do not trust webhook body alone).
    if (!deepworld_yookassa_configured()) {
        throw new RuntimeException('yookassa not configured');
    }
    $payment = deepworld_yookassa_get_payment($paymentId);
    $status = (string) ($payment['status'] ?? $status);
    $metadata = is_array($payment['metadata'] ?? null) ? $payment['metadata'] : [];
    $donationId = (int) ($metadata['donation_id'] ?? 0);

    if ($donationId <= 0 && db_table_exists('donations') && db_column_exists('donations', 'transaction_id')) {
        $stmt = db()->prepare('SELECT id FROM donations WHERE transaction_id=? LIMIT 1');
        $stmt->execute([mb_substr($paymentId, 0, 190)]);
        $donationId = (int) ($stmt->fetchColumn() ?: 0);
    }

    if ($donationId <= 0) {
        throw new RuntimeException('donation_id not found for payment ' . $paymentId);
    }

    if ($status === 'succeeded') {
        $result = deepworld_donation_complete($donationId, $paymentId, 'yookassa');
        echo json_encode(['ok' => true, 'result' => $result], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (in_array($status, ['canceled', 'cancelled'], true)) {
        if (db_table_exists('donations')) {
            db()->prepare("UPDATE donations SET status='failed' WHERE id=? AND status='pending'")->execute([$donationId]);
        }
        echo json_encode(['ok' => true, 'status' => 'canceled'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['ok' => true, 'ignored' => true, 'status' => $status], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('YooKassa webhook: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'processing_failed'], JSON_UNESCAPED_UNICODE);
}
