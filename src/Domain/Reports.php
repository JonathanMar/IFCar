<?php

declare(strict_types=1);

namespace IFCar\Domain;

use PDO;

final readonly class Reports
{
    public const REASONS = [
        'direcao' => 'Direção perigosa',
        'conduta' => 'Assédio ou desrespeito',
        'falta' => 'Não apareceu ou não avisou',
        'cobranca' => 'Cobrança pela carona',
        'perfil' => 'Perfil falso',
        'outro' => 'Outro motivo',
    ];

    public function __construct(private PDO $pdo)
    {
    }

    public function create(int $reporterId, int $reportedId, int $rideId, string $reason, string $details): void
    {
        $this->pdo->prepare(
            'INSERT INTO reports (reporter_id, reported_id, ride_id, reason, details, created_at) VALUES (?, ?, ?, ?, ?, ?)',
        )->execute([$reporterId, $reportedId, $rideId, $reason, $details, date('Y-m-d H:i:s')]);
    }

    /** @return list<array<string, string|int|null>> */
    public function open(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT r.*, a.name AS reporter_name, b.name AS reported_name, b.email AS reported_email, b.suspended_at
             FROM reports r JOIN users b ON b.id = r.reported_id LEFT JOIN users a ON a.id = r.reporter_id
             WHERE r.resolved_at IS NULL ORDER BY r.created_at LIMIT 200',
        );
        $stmt->execute();
        /** @var list<array<string, string|int|null>> $rows */
        $rows = $stmt->fetchAll();

        return $rows;
    }

    public function resolve(int $id): void
    {
        $this->pdo->prepare('UPDATE reports SET resolved_at = ? WHERE id = ? AND resolved_at IS NULL')
            ->execute([date('Y-m-d H:i:s'), $id]);
    }
}
