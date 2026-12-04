<?php
/**
 * Shared PDO database connection helper.
 */

function db_config(): array
{
    $localConfigPath = __DIR__ . '/../config/database.local.php';
    if (is_file($localConfigPath)) {
        $config = require $localConfigPath;
        if (is_array($config)) {
            return $config;
        }
    }

    return [
        'host' => getenv('TECHHUB_DB_HOST') ?: '127.0.0.1',
        'port' => getenv('TECHHUB_DB_PORT') ?: '3306',
        'dbname' => getenv('TECHHUB_DB_NAME') ?: 'techhub',
        'username' => getenv('TECHHUB_DB_USER') ?: 'root',
        'password' => getenv('TECHHUB_DB_PASS') !== false ? getenv('TECHHUB_DB_PASS') : '',
        'charset' => 'utf8mb4',
    ];
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = db_config();
    $host = (string) ($config['host'] ?? '127.0.0.1');
    $port = (string) ($config['port'] ?? '3306');
    $dbname = (string) ($config['dbname'] ?? 'techhub');
    $username = (string) ($config['username'] ?? 'root');
    $password = (string) ($config['password'] ?? '');
    $charset = (string) ($config['charset'] ?? 'utf8mb4');
    if (!in_array($charset, ['utf8mb4', 'utf8'], true)) {
        $charset = 'utf8mb4';
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $host,
        $port,
        $dbname,
        $charset
    );

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, $username, $password, $options);
        $pdo->exec("SET NAMES {$charset} COLLATE utf8mb4_unicode_ci");
    } catch (PDOException $exception) {
        error_log('[TechHub DB] Connection failed: ' . $exception->getMessage());
        throw new RuntimeException('Database service is temporarily unavailable.');
    }

    return $pdo;
}
