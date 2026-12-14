<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';

/**
 * Read MySQL connection settings from environment variables with safe local defaults.
 *
 * @return array{host:string,port:string,name:string,user:string,pass:string}
 */
function db_config(): array
{
    return [
        'host' => env_value('DB_HOST', '127.0.0.1') ?: '127.0.0.1',
        'port' => env_value('DB_PORT', '3306') ?: '3306',
        'name' => env_value('DB_NAME', 'crateledger') ?: 'crateledger',
        'user' => env_value('DB_USER', 'root') ?: 'root',
        'pass' => env_value('DB_PASS', '') ?? '',
    ];
}

function db_connect(bool $withDatabase = true): PDO
{
    $cfg = db_config();
    $dsn = sprintf(
        'mysql:host=%s;port=%s;%scharset=utf8mb4',
        $cfg['host'],
        $cfg['port'],
        $withDatabase ? 'dbname=' . $cfg['name'] . ';' : ''
    );

    return new PDO($dsn, $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function db(bool $reset = false): PDO
{
    static $pdo = null;
    if ($reset) {
        $pdo = null;
    }
    if ($pdo === null) {
        $pdo = db_connect(true);
    }
    return $pdo;
}

function db_is_initialized(): bool
{
    try {
        $pdo = db();
        $required = ['users', 'categories', 'products', 'stock_movements'];
        $placeholders = implode(',', array_fill(0, count($required), '?'));
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name IN ($placeholders)"
        );
        $stmt->execute($required);
        return (int) $stmt->fetchColumn() === count($required);
    } catch (Throwable $e) {
        return false;
    }
}
