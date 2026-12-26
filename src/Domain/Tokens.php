<?php

declare(strict_types=1);

namespace IFCar\Domain;

use PDO;

/** Links de uso único enviados por e-mail. O banco guarda só o hash: ler a tabela não permite usar um link. */
final readonly class Tokens
{
    public const RESET = 'reset';
    public const CONFIRM = 'confirm';
    private const TTL = [self::RESET => 3600, self::CONFIRM => 86400];

    public function __construct(private PDO $pdo)
    {
    }

    /** Um novo link invalida o anterior do mesmo tipo. */
    public function issue(int $userId, string $purpose): string
    {
        $token = bin2hex(random_bytes(32));
        $this->pdo->prepare('DELETE FROM tokens WHERE user_id = ? AND purpose = ?')->execute([$userId, $purpose]);
        $this->pdo->prepare('INSERT INTO tokens (id, user_id, purpose, expires_at) VALUES (?, ?, ?, ?)')
            ->execute([hash('sha256', $token), $userId, $purpose, time() + (self::TTL[$purpose] ?? 0)]);

        return $token;
    }

    public function isValid(string $token, string $purpose): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM tokens WHERE id = ? AND purpose = ? AND expires_at > ?');
        $stmt->execute([hash('sha256', $token), $purpose, time()]);

        return $stmt->fetchColumn() !== false;
    }

    /** Apagar e ler na mesma instrução garante que dois pedidos simultâneos não usem o mesmo link. */
    public function consume(string $token, string $purpose): ?int
    {
        $stmt = $this->pdo->prepare('DELETE FROM tokens WHERE id = ? AND purpose = ? AND expires_at > ? RETURNING user_id');
        $stmt->execute([hash('sha256', $token), $purpose, time()]);
        $id = $stmt->fetchColumn();
        $stmt->closeCursor();

        return $id === false ? null : (int) $id;
    }

    public function revokeAll(int $userId): void
    {
        $this->pdo->prepare('DELETE FROM tokens WHERE user_id = ?')->execute([$userId]);
    }
}
