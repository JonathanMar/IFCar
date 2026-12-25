<?php

declare(strict_types=1);

namespace IFCar\Domain;

use DateTimeImmutable;
use IFCar\Database;
use PDO;
use PDOException;

final readonly class Rides
{
    public const PER_PAGE = 20;
    private const SELECT = 'SELECT r.*, u.name AS driver_name FROM rides r JOIN users u ON u.id = r.driver_id ';

    public function __construct(private PDO $pdo)
    {
    }

    public function create(
        int $driverId,
        string $origin,
        string $destination,
        DateTimeImmutable $departsAt,
        int $seats,
        string $car,
        string $notes = '',
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO rides (driver_id, origin, destination, search_text, departs_at, seats, car, notes, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) RETURNING id',
        );
        $stmt->execute([
            $driverId, $origin, $destination, self::normalize("$origin $destination"),
            $departsAt->format('Y-m-d H:i:s'), $seats, $car, $notes, self::now(),
        ]);
        $id = (int) $stmt->fetchColumn();
        $stmt->closeCursor();

        return $id;
    }

    public function find(int $id): ?Ride
    {
        return $this->many(self::SELECT . 'WHERE r.id = ?', [$id])[0] ?? null;
    }

    /**
     * Próximas caronas ativas. Pede uma linha a mais que a página para saber se há outra.
     *
     * @return list<Ride>
     */
    public function upcoming(string $text = '', string $date = '', int $page = 1, int $limit = self::PER_PAGE + 1): array
    {
        $sql = self::SELECT . "WHERE r.status = 'active' AND r.departs_at > ?";
        $params = [self::now()];
        foreach (array_slice(preg_split('/\s+/', self::normalize($text), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 6) as $word) {
            $sql .= " AND r.search_text LIKE ? ESCAPE '!'";
            $params[] = '%' . strtr($word, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        }
        if ($date !== '') {
            $sql .= ' AND r.departs_at BETWEEN ? AND ?';
            array_push($params, "$date 00:00:00", "$date 23:59:59");
        }
        $offset = ($page - 1) * self::PER_PAGE;

        return $this->many("$sql ORDER BY r.departs_at, r.id LIMIT $limit OFFSET $offset", $params);
    }

    /** @return list<Ride> */
    public function drivenBy(int $userId): array
    {
        return $this->many(self::SELECT . 'WHERE r.driver_id = ? ORDER BY r.departs_at DESC LIMIT 100', [$userId]);
    }

    /** @return list<Ride> */
    public function bookedBy(int $userId): array
    {
        return $this->many(
            self::SELECT . 'JOIN bookings b ON b.ride_id = r.id WHERE b.passenger_id = ? ORDER BY r.departs_at DESC LIMIT 100',
            [$userId],
        );
    }

    /** @return list<User> */
    public function passengers(int $rideId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.* FROM users u JOIN bookings b ON b.passenger_id = u.id WHERE b.ride_id = ? ORDER BY b.created_at, u.id',
        );
        $stmt->execute([$rideId]);
        /** @var list<array<string, string|int|null>> $rows */
        $rows = $stmt->fetchAll();

        return array_map(User::fromRow(...), $rows);
    }

    /**
     * A vaga é tomada por um único UPDATE condicional: se duas pessoas disputam a última,
     * o banco serializa as escritas e a segunda não encontra mais linha para alterar.
     */
    public function book(int $rideId, int $passengerId): void
    {
        try {
            Database::transaction($this->pdo, function () use ($rideId, $passengerId): void {
                $stmt = $this->pdo->prepare(
                    "UPDATE rides SET seats_taken = seats_taken + 1
                     WHERE id = ? AND driver_id <> ? AND status = 'active' AND departs_at > ? AND seats_taken < seats",
                );
                $stmt->execute([$rideId, $passengerId, self::now()]);
                if ($stmt->rowCount() !== 1) {
                    throw new DomainException('Não há mais vaga nesta carona.');
                }
                $this->pdo->prepare('INSERT INTO bookings (ride_id, passenger_id, created_at) VALUES (?, ?, ?)')
                    ->execute([$rideId, $passengerId, self::now()]);
            });
        } catch (PDOException $e) {
            if (in_array($e->getCode(), ['23505', '23000'], true)) {
                throw new DomainException('Você já tem vaga nesta carona.');
            }
            throw $e;
        }
    }

    public function unbook(int $rideId, int $passengerId): void
    {
        Database::transaction($this->pdo, function () use ($rideId, $passengerId): void {
            $stmt = $this->pdo->prepare(
                "UPDATE rides SET seats_taken = seats_taken - 1
                 WHERE id = ? AND status = 'active' AND departs_at > ?
                   AND EXISTS (SELECT 1 FROM bookings WHERE ride_id = rides.id AND passenger_id = ?)",
            );
            $stmt->execute([$rideId, self::now(), $passengerId]);
            $delete = $this->pdo->prepare('DELETE FROM bookings WHERE ride_id = ? AND passenger_id = ?');
            if ($stmt->rowCount() === 1) {
                $delete->execute([$rideId, $passengerId]);
            }
            if ($stmt->rowCount() !== 1 || $delete->rowCount() !== 1) {
                throw new DomainException('Esta reserva não pode mais ser cancelada.');
            }
        });
    }

    public function cancel(int $rideId, int $driverId): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE rides SET status = 'cancelled' WHERE id = ? AND driver_id = ? AND status = 'active' AND departs_at > ?",
        );
        $stmt->execute([$rideId, $driverId, self::now()]);
        if ($stmt->rowCount() !== 1) {
            throw new DomainException('Esta carona não pode mais ser cancelada.');
        }
    }

    /** Minúsculas e sem acento, para "pocos" encontrar "Poços". */
    public static function normalize(string $text): string
    {
        return strtr(mb_strtolower($text), [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n',
        ]);
    }

    private static function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    /**
     * @param list<string|int> $params
     * @return list<Ride>
     */
    private function many(string $sql, array $params): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        /** @var list<array<string, string|int|null>> $rows */
        $rows = $stmt->fetchAll();

        return array_map(Ride::fromRow(...), $rows);
    }
}
