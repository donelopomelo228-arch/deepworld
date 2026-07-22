<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_auth_api();

try {
    $required = ['telegram_chat_id', 'telegram_code', 'telegram_code_expires'];
    $missing = array_values(array_filter(
        $required,
        static fn (string $column): bool => !db_column_exists('users', $column)
    ));

    if ($missing !== []) {
        json_success([
            'linked' => false,
            'available' => false,
            'missing_columns' => is_admin() ? $missing : [],
        ], 'Telegram будет доступен после обновления структуры базы данных.');
    }

    $stmt = db()->prepare('SELECT telegram_chat_id FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([current_user_id()]);
    json_success([
        'linked' => trim((string) $stmt->fetchColumn()) !== '',
        'available' => true,
    ]);
} catch (Throwable $exception) {
    error_log('Telegram status [' . request_id() . ']: ' . $exception->getMessage());
    json_error('Не удалось проверить подключение.', 500);
}
