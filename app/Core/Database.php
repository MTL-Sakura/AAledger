<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;

class Database
{
    /** @var PDO|null */
    private static $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $database = (string) \app_config('database.database');
        $username = (string) \app_config('database.username');

        if ($database === '' || $username === '') {
            throw new RuntimeException('数据库未配置，请检查 .env。');
        }

        $host = (string) \app_config('database.host');
        $port = (string) \app_config('database.port');
        $password = (string) \app_config('database.password');
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $database);

        self::$pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        return self::$pdo;
    }
}
