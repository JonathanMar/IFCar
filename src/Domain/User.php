<?php

declare(strict_types=1);

namespace IFCar\Domain;

final readonly class User
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public ?string $phone,
        public ?string $car,
        public string $passwordHash,
    ) {
    }

    /** @param array<string, string|int|null> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['name'],
            (string) $row['email'],
            $row['phone'] === null ? null : (string) $row['phone'],
            $row['car'] === null ? null : (string) $row['car'],
            (string) $row['password_hash'],
        );
    }
}
