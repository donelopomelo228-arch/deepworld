<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';

/**
 * Настройки Telegram-бота. Модуль можно оставить отключённым, указав пустой
 * токен. Значения задаются в config/local.php или переменных окружения.
 */

if (!defined('TELEGRAM_BOT_TOKEN')) {
    define('TELEGRAM_BOT_TOKEN', (string) env_value('TELEGRAM_BOT_TOKEN', ''));
}
if (!defined('TELEGRAM_BOT_USERNAME')) {
    define('TELEGRAM_BOT_USERNAME', ltrim((string) env_value('TELEGRAM_BOT_USERNAME', 'deepworld_site_bot'), '@'));
}
if (!defined('DEEPWORLD_SITE_URL')) {
    define('DEEPWORLD_SITE_URL', rtrim((string) env_value('DEEPWORLD_SITE_URL', APP_URL), '/'));
}
if (!defined('TELEGRAM_WEBHOOK_KEY')) {
    $fallbackKey = TELEGRAM_BOT_TOKEN !== '' ? substr(hash('sha256', TELEGRAM_BOT_TOKEN . '|deepworld-webhook'), 0, 48) : '';
    define('TELEGRAM_WEBHOOK_KEY', (string) env_value('TELEGRAM_WEBHOOK_KEY', $fallbackKey));
}
if (!defined('TELEGRAM_WEBHOOK_SECRET')) {
    $fallbackSecret = TELEGRAM_BOT_TOKEN !== '' ? 'dw_' . substr(hash('sha256', TELEGRAM_BOT_TOKEN . '|telegram-secret'), 0, 40) : '';
    define('TELEGRAM_WEBHOOK_SECRET', (string) env_value('TELEGRAM_WEBHOOK_SECRET', $fallbackSecret));
}
