<?php
declare(strict_types=1);

if (defined('DEEPWORLD_BOOTSTRAPPED')) {
    return;
}
define('DEEPWORLD_BOOTSTRAPPED', true);
define('BASE_PATH', dirname(__DIR__));

require_once BASE_PATH . '/config/app.php';

error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = app_request_is_https();
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/http.php';
require_once BASE_PATH . '/includes/security.php';
require_once BASE_PATH . '/includes/rate_limit.php';
require_once BASE_PATH . '/includes/users.php';
require_once BASE_PATH . '/includes/crypto.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/notifications.php';
require_once BASE_PATH . '/includes/launcher.php';
require_once BASE_PATH . '/includes/donations.php';
require_once BASE_PATH . '/includes/community.php';

/** @var PDO $pdo */
$pdo = db();

function app_path(string $path = ''): string
{
    return BASE_PATH . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

function redirect(string $path, int $status = 302): never
{
    $target = safe_internal_path($path, '/index.php');
    header('Location: ' . $target, true, $status);
    exit;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function is_authenticated(): bool
{
    return current_user_id() !== null;
}

function is_trusted_proxy(string $ip): bool
{
    if (!TRUST_PROXY_HEADERS || !filter_var($ip, FILTER_VALIDATE_IP)) {
        return false;
    }
    return TRUSTED_PROXIES !== [] && in_array($ip, TRUSTED_PROXIES, true);
}

function client_ip(): string
{
    $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    if (is_trusted_proxy($remote)) {
        $forwarded = (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '');
        foreach (array_map('trim', explode(',', $forwarded)) as $candidate) {
            if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                return $candidate;
            }
        }
    }
    return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '0.0.0.0';
}

function request_id(): string
{
    static $id = null;
    if ($id === null) {
        $id = substr(bin2hex(random_bytes(12)), 0, 20);
    }
    return $id;
}

function db_current_database(): string
{
    static $database = null;
    if (is_string($database)) {
        return $database;
    }
    try {
        $value = db()->query('SELECT DATABASE()')->fetchColumn();
        return $database = is_string($value) ? $value : '';
    } catch (Throwable $exception) {
        error_log('db_current_database: ' . $exception->getMessage());
        return $database = '';
    }
}

function db_schema_cache_clear(): void
{
    $GLOBALS['DEEPWORLD_DB_SCHEMA_CACHE'] = ['tables' => [], 'columns' => [], 'indexes' => []];
}

function db_table_exists(string $table, bool $refresh = false): bool
{
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table) ?? '';
    if ($table === '') return false;
    if (!isset($GLOBALS['DEEPWORLD_DB_SCHEMA_CACHE'])) db_schema_cache_clear();
    $key = db_current_database() . '.' . $table;
    if ($refresh) unset($GLOBALS['DEEPWORLD_DB_SCHEMA_CACHE']['tables'][$key]);
    if (array_key_exists($key, $GLOBALS['DEEPWORLD_DB_SCHEMA_CACHE']['tables'])) {
        return (bool) $GLOBALS['DEEPWORLD_DB_SCHEMA_CACHE']['tables'][$key];
    }
    try {
        $stmt = db()->prepare('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? LIMIT 1');
        $stmt->execute([$table]);
        return $GLOBALS['DEEPWORLD_DB_SCHEMA_CACHE']['tables'][$key] = (bool) $stmt->fetchColumn();
    } catch (Throwable $exception) {
        error_log('db_table_exists: ' . $exception->getMessage());
        return $GLOBALS['DEEPWORLD_DB_SCHEMA_CACHE']['tables'][$key] = false;
    }
}

function db_column_exists(string $table, string $column, bool $refresh = false): bool
{
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table) ?? '';
    $column = preg_replace('/[^a-zA-Z0-9_]/', '', $column) ?? '';
    if ($table === '' || $column === '') return false;
    if (!isset($GLOBALS['DEEPWORLD_DB_SCHEMA_CACHE'])) db_schema_cache_clear();
    $key = db_current_database() . '.' . $table . '.' . $column;
    if ($refresh) unset($GLOBALS['DEEPWORLD_DB_SCHEMA_CACHE']['columns'][$key]);
    if (array_key_exists($key, $GLOBALS['DEEPWORLD_DB_SCHEMA_CACHE']['columns'])) {
        return (bool) $GLOBALS['DEEPWORLD_DB_SCHEMA_CACHE']['columns'][$key];
    }
    try {
        $stmt = db()->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1');
        $stmt->execute([$table, $column]);
        return $GLOBALS['DEEPWORLD_DB_SCHEMA_CACHE']['columns'][$key] = (bool) $stmt->fetchColumn();
    } catch (Throwable $exception) {
        error_log('db_column_exists: ' . $exception->getMessage());
        return $GLOBALS['DEEPWORLD_DB_SCHEMA_CACHE']['columns'][$key] = false;
    }
}

function db_index_exists(string $table, string $index, bool $refresh = false): bool
{
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table) ?? '';
    $index = preg_replace('/[^a-zA-Z0-9_]/', '', $index) ?? '';
    if ($table === '' || $index === '') return false;
    if (!isset($GLOBALS['DEEPWORLD_DB_SCHEMA_CACHE']['indexes'])) {
        $GLOBALS['DEEPWORLD_DB_SCHEMA_CACHE']['indexes'] = [];
    }
    $key = db_current_database() . '.' . $table . '.' . $index;
    if ($refresh) unset($GLOBALS['DEEPWORLD_DB_SCHEMA_CACHE']['indexes'][$key]);
    if (array_key_exists($key, $GLOBALS['DEEPWORLD_DB_SCHEMA_CACHE']['indexes'])) {
        return (bool) $GLOBALS['DEEPWORLD_DB_SCHEMA_CACHE']['indexes'][$key];
    }
    try {
        $stmt = db()->prepare('SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=? LIMIT 1');
        $stmt->execute([$table, $index]);
        return $GLOBALS['DEEPWORLD_DB_SCHEMA_CACHE']['indexes'][$key] = (bool) $stmt->fetchColumn();
    } catch (Throwable $exception) {
        error_log('db_index_exists: ' . $exception->getMessage());
        return $GLOBALS['DEEPWORLD_DB_SCHEMA_CACHE']['indexes'][$key] = false;
    }
}

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Request-ID: ' . request_id());
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(self)');
    header('Cross-Origin-Opener-Policy: same-origin-allow-popups');
    if (auth_cookie_secure()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

auth_bootstrap();
