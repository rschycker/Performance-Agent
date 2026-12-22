<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                getenv('MARIADB_HOST') ?: '127.0.0.1',
                getenv('MARIADB_PORT') ?: '3306',
                getenv('MARIADB_PATH') ?: 'main'
            );
            self::$pdo = new PDO($dsn, getenv('MARIADB_USERNAME') ?: 'user', getenv('MARIADB_PASSWORD') ?: '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        }

        return self::$pdo;
    }
}
