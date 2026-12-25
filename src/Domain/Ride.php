<?php

declare(strict_types=1);

namespace IFCar\Domain;

use DateTimeImmutable;

final readonly class Ride
{
    public function __construct(
        public int $id,
        public int $driverId,
        public string $driverName,
        public string $origin,
        public string $destination,
        public DateTimeImmutable $departsAt,
        public string $car,
        public string $notes,
        public int $seats,
        public int $seatsTaken,
        public bool $cancelled,
    ) {
    }

    /** @param array<string, string|int|null> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['driver_id'],
            (string) $row['driver_name'],
            (string) $row['origin'],
            (string) $row['destination'],
            new DateTimeImmutable((string) $row['departs_at']),
            (string) $row['car'],
            (string) $row['notes'],
            (int) $row['seats'],
            (int) $row['seats_taken'],
            $row['status'] === 'cancelled',
        );
    }

    public function seatsLeft(): int
    {
        return $this->seats - $this->seatsTaken;
    }

    public function isOpen(): bool
    {
        return !$this->cancelled && $this->departsAt > new DateTimeImmutable();
    }
}
