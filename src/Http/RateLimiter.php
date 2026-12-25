<?php

declare(strict_types=1);

namespace IFCar\Http;

use PDO;

final readonly class RateLimiter
{
    public function __construct(private PDO $pdo)
    {
    }

    /** Conta a tentativa e lança 429 quando passa do limite na janela. */
    public function hit(string $key, int $limit, int $seconds = 900): void
    {
        $now = time();
        $stmt = $this->pdo->prepare(
            'INSERT INTO rate_limits (id, hits, reset_at) VALUES (:id, 1, :reset)
             ON CONFLICT (id) DO UPDATE SET
                hits = CASE WHEN rate_limits.reset_at <= :now1 THEN 1 ELSE rate_limits.hits + 1 END,
                reset_at = CASE WHEN rate_limits.reset_at <= :now2 THEN excluded.reset_at ELSE rate_limits.reset_at END
             RETURNING hits',
        );
        $stmt->execute(['id' => hash('sha256', $key), 'reset' => $now + $seconds, 'now1' => $now, 'now2' => $now]);
        $hits = (int) $stmt->fetchColumn();
        $stmt->closeCursor();

        if (random_int(1, 100) === 1) {
            $this->pdo->prepare('DELETE FROM rate_limits WHERE reset_at <= ?')->execute([$now]);
        }
        if ($hits > $limit) {
            throw new HttpException(429, 'Muitas tentativas seguidas. Espere 15 minutos e tente de novo.');
        }
    }

    public function clear(string $key): void
    {
        $this->pdo->prepare('DELETE FROM rate_limits WHERE id = ?')->execute([hash('sha256', $key)]);
    }
}
