<?php

declare(strict_types=1);

namespace IFCar\Domain;

use DateTimeImmutable;
use PDO;

/** Apaga o que não é mais necessário. Os prazos estão na página de privacidade. */
final readonly class Retention
{
    public const RIDE_DAYS = 90;
    public const REPORT_DAYS = 180;
    public const UNCONFIRMED_DAYS = 7;

    public function __construct(private PDO $pdo)
    {
    }

    public function run(): void
    {
        $before = static fn (int $days): string => (new DateTimeImmutable("-$days days"))->format('Y-m-d H:i:s');
        $this->pdo->prepare('DELETE FROM rides WHERE departs_at < ?')->execute([$before(self::RIDE_DAYS)]);
        $this->pdo->prepare('DELETE FROM reports WHERE resolved_at < ?')->execute([$before(self::REPORT_DAYS)]);
        // Sem confirmar o e-mail ninguém reserva nem oferece, então estas contas não têm caronas.
        $this->pdo->prepare(
            'DELETE FROM users WHERE verified_at IS NULL AND created_at < ?
               AND NOT EXISTS (SELECT 1 FROM rides WHERE driver_id = users.id)
               AND NOT EXISTS (SELECT 1 FROM bookings WHERE passenger_id = users.id)',
        )->execute([$before(self::UNCONFIRMED_DAYS)]);
        foreach (['tokens' => 'expires_at', 'sessions' => 'expires_at', 'rate_limits' => 'reset_at'] as $table => $column) {
            $this->pdo->prepare("DELETE FROM $table WHERE $column <= ?")->execute([time()]);
        }
    }
}
