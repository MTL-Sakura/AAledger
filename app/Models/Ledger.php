<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Throwable;

class Ledger
{
    public static function all(): array
    {
        $sql = 'SELECT l.*,
                   COUNT(DISTINCT p.id) AS participant_count,
                   COUNT(DISTINCT e.id) AS entry_count
                FROM ledgers l
                LEFT JOIN participants p ON p.ledger_id = l.id
                LEFT JOIN entries e ON e.ledger_id = l.id
                GROUP BY l.id
                ORDER BY l.updated_at DESC, l.id DESC';

        return Database::pdo()->query($sql)->fetchAll();
    }

    public static function create(string $name, array $participantNames): int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('INSERT INTO ledgers (name, share_token) VALUES (:name, :share_token)');
            $stmt->execute([
                'name' => $name,
                'share_token' => self::uniqueShareToken(),
            ]);
            $ledgerId = (int) $pdo->lastInsertId();

            $sortOrder = 1;
            foreach ($participantNames as $participantName) {
                Participant::add($ledgerId, $participantName, $sortOrder);
                $sortOrder++;
            }

            $pdo->commit();
            return $ledgerId;
        } catch (Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM ledgers WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $ledger = $stmt->fetch();

        return $ledger ?: null;
    }

    public static function findByToken(string $token): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM ledgers WHERE share_token = :token LIMIT 1');
        $stmt->execute(['token' => $token]);
        $ledger = $stmt->fetch();

        return $ledger ?: null;
    }

    public static function updateName(int $id, string $name): void
    {
        $stmt = Database::pdo()->prepare('UPDATE ledgers SET name = :name WHERE id = :id');
        $stmt->execute(['id' => $id, 'name' => $name]);
    }

    public static function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM ledgers WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public static function participants(int $ledgerId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT * FROM participants WHERE ledger_id = :ledger_id ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute(['ledger_id' => $ledgerId]);

        return $stmt->fetchAll();
    }

    public static function entries(int $ledgerId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT e.*, p.name AS participant_name
             FROM entries e
             INNER JOIN participants p ON p.id = e.participant_id
             WHERE e.ledger_id = :ledger_id
             ORDER BY e.created_at DESC, e.id DESC'
        );
        $stmt->execute(['ledger_id' => $ledgerId]);

        return $stmt->fetchAll();
    }

    private static function uniqueShareToken(): string
    {
        do {
            $token = \random_token();
            $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM ledgers WHERE share_token = :token');
            $stmt->execute(['token' => $token]);
        } while ((int) $stmt->fetchColumn() > 0);

        return $token;
    }
}
