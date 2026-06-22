<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Entry
{
    public static function create(int $ledgerId, int $participantId, string $type, string $content, int $amountCent): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO entries (ledger_id, participant_id, type, content, amount_cent)
             VALUES (:ledger_id, :participant_id, :type, :content, :amount_cent)'
        );
        $stmt->execute([
            'ledger_id' => $ledgerId,
            'participant_id' => $participantId,
            'type' => $type,
            'content' => $content,
            'amount_cent' => $amountCent,
        ]);

        return (int) Database::pdo()->lastInsertId();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM entries WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $entry = $stmt->fetch();

        return $entry ?: null;
    }

    public static function update(int $id, string $type, string $content, int $amountCent): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE entries
             SET type = :type, content = :content, amount_cent = :amount_cent
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'type' => $type,
            'content' => $content,
            'amount_cent' => $amountCent,
        ]);
    }

    public static function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM entries WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}

