<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host = app_env('DB_HOST', 'localhost');
        $port = app_env('DB_PORT', '3306');
        $name = app_env('DB_DATABASE');
        $user = app_env('DB_USERNAME');
        $password = app_env('DB_PASSWORD', '') ?? '';
        $charset = app_env('DB_CHARSET', 'utf8mb4');

        if ($name === null || $name === '' || $user === null || $user === '') {
            throw new RuntimeException('Database configuration is incomplete.');
        }

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $name, $charset);
        self::$connection = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);

        return self::$connection;
    }

    private function __construct()
    {
    }
}
