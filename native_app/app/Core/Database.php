<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $connection = null;
    private static int $savepointSequence = 0;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host = app_env('DB_HOST', 'localhost') ?? 'localhost';
        $port = app_env('DB_PORT', '3306') ?? '3306';
        $name = app_env('DB_DATABASE');
        $user = app_env('DB_USERNAME');
        $password = app_env('DB_PASSWORD', '') ?? '';
        $charset = app_env('DB_CHARSET', 'utf8mb4') ?? 'utf8mb4';
        $timezone = app_env('DB_TIMEZONE', '+03:30') ?? '+03:30';

        if ($name === null || !preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
            throw new RuntimeException('Database name is missing or invalid.');
        }
        if ($user === null || $user === '') {
            throw new RuntimeException('Database username is missing.');
        }
        if (!preg_match('/^[a-zA-Z0-9._:-]+$/', $host)) {
            throw new RuntimeException('Database host is invalid.');
        }
        if (!ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
            throw new RuntimeException('Database port is invalid.');
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $charset)) {
            throw new RuntimeException('Database charset is invalid.');
        }
        if (!preg_match('/^[+-](?:0[0-9]|1[0-4]):[0-5][0-9]$/', $timezone)) {
            throw new RuntimeException('Database timezone offset is invalid.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $host,
            (int) $port,
            $name,
            $charset
        );

        self::$connection = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::ATTR_PERSISTENT => false,
        ]);
        self::$connection->exec("SET time_zone = " . self::$connection->quote($timezone));

        return self::$connection;
    }

    /**
     * Run a database operation atomically.
     *
     * Nested calls use savepoints so service methods can safely compose
     * smaller transactional operations without committing their caller's work.
     */
    public static function transaction(callable $callback): mixed
    {
        $pdo = self::connection();
        $isNested = $pdo->inTransaction();
        $savepoint = null;

        if ($isNested) {
            $savepoint = 'parcham_sp_' . (++self::$savepointSequence);
            $pdo->exec('SAVEPOINT ' . $savepoint);
        } else {
            $pdo->beginTransaction();
        }

        try {
            $result = $callback($pdo);

            if ($isNested) {
                $pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
            } else {
                $pdo->commit();
            }

            return $result;
        } catch (Throwable $exception) {
            if ($isNested && $pdo->inTransaction()) {
                $pdo->exec('ROLLBACK TO SAVEPOINT ' . $savepoint);
                $pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
            } elseif ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }

    private function __construct()
    {
    }
}
