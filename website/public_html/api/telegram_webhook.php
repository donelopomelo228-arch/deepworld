<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/telegram.php');

header('Cache-Control: no-store');

$webhookKey = (string) ($_GET['key'] ?? '');
if ($webhookKey === '' || !hash_equals((string) TELEGRAM_WEBHOOK_KEY, $webhookKey)) {
    http_response_code(403);
    exit('Forbidden');
}

$providedSecret = (string) ($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '');
if ($providedSecret === '' || !hash_equals((string) TELEGRAM_WEBHOOK_SECRET, $providedSecret)) {
    http_response_code(403);
    exit('Invalid secret');
}

$rawUpdate = file_get_contents('php://input');
$update = json_decode((string) $rawUpdate, true);
if (!is_array($update)) {
    http_response_code(400);
    exit('Invalid JSON');
}

telegram_runtime_record_update($update);

$message = $update['message'] ?? null;
if (!is_array($message)) {
    http_response_code(200);
    exit('Ignored');
}

$chatId = $message['chat']['id'] ?? null;
$chatType = (string) ($message['chat']['type'] ?? '');
$text = trim((string) ($message['text'] ?? ''));

if ($chatId === null || $chatType !== 'private') {
    http_response_code(200);
    exit('Ignored');
}

if (preg_match('/^\/help(?:@\w+)?\s*$/u', $text)) {
    telegram_webhook_reply(
        $chatId,
        "DeepWorld.site — бот подключения аккаунта.\n\n"
        . "1. Откройте настройки аккаунта на сайте.\n"
        . "2. Выберите «Подключения» → Telegram.\n"
        . "3. Создайте код и откройте специальную ссылку.\n\n"
        . "Обычная команда /start без кода не привязывает аккаунт."
    );
}

if (!preg_match('/^\/start(?:@\w+)?(?:\s+([A-Za-z0-9_-]{1,64}))?\s*$/u', $text, $matches)) {
    telegram_webhook_reply($chatId, 'Команда не распознана. Используйте /help для справки.');
}

$code = (string) ($matches[1] ?? '');
if ($code === '') {
    telegram_webhook_reply(
        $chatId,
        "Бот DeepWorld работает.\n\n"
        . "Чтобы привязать аккаунт, создайте одноразовый код на сайте в разделе «Настройки → Подключения» и откройте выданную ссылку."
    );
}

try {
    $requiredColumns = ['telegram_chat_id', 'telegram_code', 'telegram_code_expires'];
    foreach ($requiredColumns as $column) {
        if (!db_column_exists('users', $column)) {
            telegram_webhook_reply($chatId, 'Функция привязки временно недоступна: база данных ещё не обновлена.');
        }
    }

    db()->beginTransaction();

    $stmt = db()->prepare(
        'SELECT id
         FROM users
         WHERE telegram_code = ?
           AND telegram_code_expires IS NOT NULL
           AND telegram_code_expires > NOW()
         LIMIT 1
         FOR UPDATE'
    );
    $stmt->execute([$code]);
    $userId = (int) $stmt->fetchColumn();

    if ($userId <= 0) {
        db()->rollBack();
        telegram_webhook_reply($chatId, 'Код не найден, уже использован или истёк. Создайте новый код на сайте.');
    }

    $stmt = db()->prepare('UPDATE users SET telegram_chat_id = NULL WHERE telegram_chat_id = ? AND id <> ?');
    $stmt->execute([(string) $chatId, $userId]);

    $stmt = db()->prepare(
        'UPDATE users
         SET telegram_chat_id = ?, telegram_code = NULL, telegram_code_expires = NULL
         WHERE id = ?'
    );
    $stmt->execute([(string) $chatId, $userId]);

    db()->commit();

    telegram_webhook_reply(
        $chatId,
        "Аккаунт DeepWorld успешно привязан!\n\nТеперь бот сможет отправлять уведомления о входах и важных событиях проекта."
    );
} catch (Throwable $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    error_log('Telegram webhook error: ' . $e->getMessage());
    telegram_runtime_state_update([
        'last_handler_error' => $e->getMessage(),
        'last_handler_error_at' => time(),
    ]);

    // Telegram не должен повторять одно и то же обновление из-за внутренней ошибки.
    telegram_webhook_reply($chatId, 'Произошла ошибка при привязке. Попробуйте создать новый код на сайте.');
}
