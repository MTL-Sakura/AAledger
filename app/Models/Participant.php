<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Participant
{
    public static function add(int $ledgerId, string $name, ?int $sortOrder = null): int
    {
        if (self::nameExists($ledgerId, $name)) {
            throw new \InvalidArgumentException('同一个账本里参与人姓名不能重复。');
        }

        if ($sortOrder === null) {
            $stmt = Database::pdo()->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM participants WHERE ledger_id = :ledger_id');
            $stmt->execute(['ledger_id' => $ledgerId]);
            $sortOrder = (int) $stmt->fetchColumn();
        }

        $stmt = Database::pdo()->prepare(
            'INSERT INTO participants (ledger_id, name, edit_token, sort_order)
             VALUES (:ledger_id, :name, :edit_token, :sort_order)'
        );
        $stmt->execute([
            'ledger_id' => $ledgerId,
            'name' => $name,
            'edit_token' => self::uniqueEditToken(),
            'sort_order' => $sortOrder,
        ]);

        return (int) Database::pdo()->lastInsertId();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM participants WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $participant = $stmt->fetch();

        return $participant ?: null;
    }

    public static function nameExists(int $ledgerId, string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM participants WHERE ledger_id = :ledger_id AND name = :name';
        $params = [
            'ledger_id' => $ledgerId,
            'name' => $name,
        ];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    public static function findByToken(int $ledgerId, string $token): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT * FROM participants WHERE ledger_id = :ledger_id AND edit_token = :token LIMIT 1'
        );
        $stmt->execute([
            'ledger_id' => $ledgerId,
            'token' => $token,
        ]);
        $participant = $stmt->fetch();

        return $participant ?: null;
    }

    public static function updateName(int $id, string $name): void
    {
        $stmt = Database::pdo()->prepare('UPDATE participants SET name = :name WHERE id = :id');
        $stmt->execute(['id' => $id, 'name' => $name]);
    }

    public static function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM participants WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public static function regenerateToken(int $id): string
    {
        $token = self::uniqueEditToken();
        $stmt = Database::pdo()->prepare('UPDATE participants SET edit_token = :token WHERE id = :id');
        $stmt->execute(['id' => $id, 'token' => $token]);

        return $token;
    }

    private static function uniqueEditToken(): string
    {
        do {
            $token = \random_token();
            $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM participants WHERE edit_token = :token');
            $stmt->execute(['token' => $token]);
        } while ((int) $stmt->fetchColumn() > 0);

        return $token;
    }
}
