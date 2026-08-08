<?php
declare(strict_types=1);

/**
 * Общие настройки DeepWorld.
 *
 * Приоритет значений: config/local.php -> переменные окружения -> значение
 * по умолчанию. Файл local.php не входит в релиз и закрыт правилами Apache.
 */

/** @var array<string,mixed> $DEEPWORLD_LOCAL_CONFIG */
$DEEPWORLD_LOCAL_CONFIG = [];
$localConfigPath = __DIR__ . '/local.php';
if (is_file($localConfigPath)) {
    $loadedConfig = require $localConfigPath;
    if (is_array($loadedConfig)) {
        $DEEPWORLD_LOCAL_CONFIG = $loadedConfig;
    }
    unset($loadedConfig);
}

function env_value(string $name, mixed $default = null): mixed
{
    global $DEEPWORLD_LOCAL_CONFIG;

    if (array_key_exists($name, $DEEPWORLD_LOCAL_CONFIG)) {
        $localValue = $DEEPWORLD_LOCAL_CONFIG[$name];
        return $localValue === '' ? $default : $localValue;
    }

    $value = $_ENV[$name] ?? $_SERVER[$name] ?? getenv($name);
    if ($value === false || $value === null || $value === '') {
        return $default;
    }

    return $value;
}

function env_bool(string $name, bool $default = false): bool
{
    $value = env_value($name);
    if ($value === null) {
        return $default;
    }

    return filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? $default;
}

if (!defined('APP_NAME')) {
    define('APP_NAME', (string) env_value('APP_NAME', 'DeepWorld'));
}
if (!defined('APP_URL')) {
    define('APP_URL', rtrim((string) env_value('APP_URL', 'https://deepworld.site'), '/'));
}
if (!defined('APP_ENV')) {
    define('APP_ENV', strtolower((string) env_value('APP_ENV', 'production')));
}
if (!defined('APP_DEBUG')) {
    define('APP_DEBUG', env_bool('APP_DEBUG', APP_ENV === 'development'));
}
if (!defined('APP_KEY')) {
    define('APP_KEY', (string) env_value('APP_KEY', ''));
}
if (!defined('APP_TIMEZONE')) {
    define('APP_TIMEZONE', (string) env_value('APP_TIMEZONE', 'Europe/Moscow'));
}
if (!defined('SESSION_NAME')) {
    define('SESSION_NAME', (string) env_value('SESSION_NAME', 'DEEPWORLDSESSID'));
}
if (!defined('SESSION_IDLE_TTL')) {
    define('SESSION_IDLE_TTL', max(900, (int) env_value('SESSION_IDLE_TTL', 7200)));
}
if (!defined('REMEMBER_TTL')) {
    define('REMEMBER_TTL', max(86400, (int) env_value('REMEMBER_TTL', 2592000)));
}
if (!defined('TRUST_PROXY_HEADERS')) {
    define('TRUST_PROXY_HEADERS', env_bool('TRUST_PROXY_HEADERS', false));
}
if (!defined('TRUSTED_PROXIES')) {
    $proxies = array_values(array_filter(array_map('trim', explode(',', (string) env_value('TRUSTED_PROXIES', '')))));
    define('TRUSTED_PROXIES', $proxies);
}
if (!defined('LAUNCHER_PUBLISH_TOKEN')) {
    define('LAUNCHER_PUBLISH_TOKEN', (string) env_value('LAUNCHER_PUBLISH_TOKEN', ''));
}
if (!defined('DEVELOPMENT')) {
    define('DEVELOPMENT', APP_DEBUG);
}

if (function_exists('date_default_timezone_set')) {
    date_default_timezone_set(APP_TIMEZONE);
}

function app_request_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }
    if (!TRUST_PROXY_HEADERS) {
        return false;
    }
    $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $trusted = TRUSTED_PROXIES !== [] && in_array($remote, TRUSTED_PROXIES, true);
    return $trusted && strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}
