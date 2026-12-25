<?php

declare(strict_types=1);

namespace IFCar\Http;

use PDO;
use SessionHandlerInterface;
use SessionUpdateTimestampHandlerInterface;

/**
 * Sessões no banco: funcionam com várias instâncias do contêiner.
 * O ID é guardado como hash, então um vazamento da tabela não entrega sessões válidas.
 */
final readonly class DatabaseSessionHandler implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    public const TTL = 60 * 60 * 24 * 7;

    public function __construct(private PDO $pdo)
    {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string
    {
        $stmt = $this->pdo->prepare('SELECT data FROM sessions WHERE id = ? AND expires_at > ?');
        $stmt->execute([hash('sha256', $id), time()]);
        $data = $stmt->fetchColumn();

        return is_string($data) ? (string) base64_decode($data, true) : '';
    }

    public function write(string $id, string $data): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO sessions (id, data, expires_at) VALUES (?, ?, ?)
             ON CONFLICT (id) DO UPDATE SET data = excluded.data, expires_at = excluded.expires_at',
        );

        return $stmt->execute([hash('sha256', $id), base64_encode($data), time() + self::TTL]);
    }

    public function destroy(string $id): bool
    {
        return $this->pdo->prepare('DELETE FROM sessions WHERE id = ?')->execute([hash('sha256', $id)]);
    }

    public function gc(int $max_lifetime): int
    {
        $stmt = $this->pdo->prepare('DELETE FROM sessions WHERE expires_at <= ?');
        $stmt->execute([time()]);

        return $stmt->rowCount();
    }

    /** Usado pelo session.use_strict_mode para recusar IDs que o servidor não criou. */
    public function validateId(string $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM sessions WHERE id = ? AND expires_at > ?');
        $stmt->execute([hash('sha256', $id), time()]);

        return $stmt->fetchColumn() !== false;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }
}
