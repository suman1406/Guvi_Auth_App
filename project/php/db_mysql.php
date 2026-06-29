<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function mysqlConnection(): PDO
{
    static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    $host = configValue('MYSQL_HOST', '127.0.0.1');
    $port = configValue('MYSQL_PORT', '3306');
    $database = configValue('MYSQL_DATABASE', 'guvi_auth');
    $charset = configValue('MYSQL_CHARSET', 'utf8mb4');
    $username = configValue('MYSQL_USERNAME', 'root');
    $password = configValue('MYSQL_PASSWORD', '');

    $dsn = "mysql:host={$host};port={$port};dbname={$database};charset={$charset}";

    try {
        $connection = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $exception) {
        sendJsonResponse(false, 'Unable to connect to MySQL.', [], 500);
    }

    return $connection;
}
