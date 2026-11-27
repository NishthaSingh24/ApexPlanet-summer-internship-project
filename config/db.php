<?php
/**
 * Database Configuration and PDO Connection
 *
 * Loads configuration from .env (if present) or environment variables
 * and establishes a secure PDO connection to MySQL/MariaDB.
 */

declare(strict_types=1);

/**
 * Load key=value pairs from a .env file into $_ENV if not already set.
 */
function load_env(string $envPath): void
{
    if (!is_file($envPath) || !is_readable($envPath)) {
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $pos = strpos($trimmed, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $pos));
        $val = trim(substr($trimmed, $pos + 1));

        // Strip matching surrounding quotes
        if (strlen($val) >= 2 && (
            ($val[0] === '"' && $val[strlen($val) - 1] === '"') ||
            ($val[0] === "'" && $val[strlen($val) - 1] === "'")
        )) {
            $val = substr($val, 1, -1);
        }

        if ($key !== '' && getenv($key) === false && !array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $val;
        }
    }
}

load_env(dirname(__DIR__) . '/.env');

function env_value(string $key, string $default = ''): string
{
    $val = getenv($key);
    if ($val !== false) {
        return $val;
    }
    return isset($_ENV[$key]) ? (string) $_ENV[$key] : $default;
}

/**
 * Returns a shared PDO instance configured for security and UTF-8.
 */
function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host    = env_value('DB_HOST', '127.0.0.1');
    $port    = env_value('DB_PORT', '3306');
    $dbName  = env_value('DB_NAME', 'blog');
    $user    = env_value('DB_USER', 'root');
    $pass    = env_value('DB_PASS', '');
    $charset = env_value('DB_CHARSET', 'utf8mb4');

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $host,
        $port,
        $dbName,
        $charset
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        error_log('Database connection failed: ' . $e->getMessage());
        http_response_code(500);
        exit('A database error occurred. Please check your configuration and try again later.');
    }

    return $pdo;
}
