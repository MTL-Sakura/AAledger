<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class AdminUser
{
    public static function count(): int
    {
        return (int) Database::pdo()->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
    }

    public static function create(string $username, string $password): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO admin_users (username, password_hash) VALUES (:username, :password_hash)'
        );
        $stmt->execute([
            'username' => $username,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        return (int) Database::pdo()->lastInsertId();
    }

    public static function findByUsername(string $username): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM admin_users WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public static function verify(string $username, string $password): ?array
    {
        $user = self::findByUsername($username);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return null;
        }

        return $user;
    }
}

