<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';

if (!defined('DB_HOST')) {
    define('DB_HOST', (string) env_value('DB_HOST', 'localhost'));
}
if (!defined('DB_PORT')) {
    define('DB_PORT', max(1, (int) env_value('DB_PORT', 3306)));
}
if (!defined('DB_NAME')) {
    define('DB_NAME', (string) env_value('DB_NAME', 'deepworld'));
}
if (!defined('DB_USER')) {
    define('DB_USER', (string) env_value('DB_USER', 'deepworld'));
}
if (!defined('DB_PASS')) {
    define('DB_PASS', (string) env_value('DB_PASS', ''));
}
if (!defined('DB_CHARSET')) {
    define('DB_CHARSET', 'utf8mb4');
}

final class Database
{
    private static ?self $instance = null;
    private PDO $pdo;

    private function __construct()
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $this->pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::ATTR_TIMEOUT => 8,
        ]);

        $this->pdo->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
        $offset = date('P');
        $this->pdo->exec("SET time_zone = " . $this->pdo->quote($offset));
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    private function __clone(): void
    {
    }

    public function __wakeup(): never
    {
        throw new LogicException('Database singleton cannot be unserialized.');
    }
}

function db(): PDO
{
    return Database::getInstance()->getConnection();
}


try {
    $pdo = db();
} catch (Throwable $exception) {
    error_log('Database connection error: ' . $exception->getMessage());
    http_response_code(503);
    exit(APP_DEBUG ? 'Database error: ' . $exception->getMessage() : 'Сервис временно недоступен. Попробуйте позже.');
}
