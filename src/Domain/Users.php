<?php

declare(strict_types=1);

namespace IFCar\Domain;

use IFCar\Database;
use PDO;
use PDOException;

final readonly class Users
{
    public function __construct(private PDO $pdo, private int $bcryptCost = 12)
    {
    }

    public function find(int $id): ?User
    {
        return $this->one('SELECT * FROM users WHERE id = ?', $id);
    }

    /** Leva o mesmo tempo exista ou não a conta, para não revelar quem é cadastrado. */
    public function authenticate(string $email, string $password): ?User
    {
        $user = $this->one('SELECT * FROM users WHERE email = ?', mb_strtolower($email));
        static $dummy = null;
        $dummy ??= password_hash('senha-que-ninguem-usa', PASSWORD_BCRYPT, ['cost' => $this->bcryptCost]);
        $valid = password_verify($password, $user->passwordHash ?? $dummy);

        return $valid ? $user : null;
    }

    public function create(string $name, string $email, string $password, ?string $phone = null, ?string $car = null): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (name, email, phone, car, password_hash, created_at) VALUES (?, ?, ?, ?, ?, ?) RETURNING id',
        );
        try {
            $stmt->execute([
                $name, mb_strtolower($email), $phone, $car,
                password_hash($password, PASSWORD_BCRYPT, ['cost' => $this->bcryptCost]), date('Y-m-d H:i:s'),
            ]);
        } catch (PDOException $e) {
            if (in_array($e->getCode(), ['23505', '23000'], true)) {
                throw new DomainException('Já existe uma conta com este e-mail.');
            }
            throw $e;
        }
        $id = (int) $stmt->fetchColumn();
        $stmt->closeCursor();

        return $id;
    }

    public function update(int $id, string $name, ?string $phone, ?string $car): void
    {
        $this->pdo->prepare('UPDATE users SET name = ?, phone = ?, car = ? WHERE id = ?')
            ->execute([$name, $phone, $car, $id]);
    }

    public function setPhone(int $id, string $phone): void
    {
        $this->pdo->prepare('UPDATE users SET phone = ? WHERE id = ?')->execute([$phone, $id]);
    }

    /** Apaga a conta e tudo ligado a ela (LGPD, art. 18), devolvendo as vagas reservadas. */
    public function delete(int $id): void
    {
        Database::transaction($this->pdo, function () use ($id): void {
            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM rides WHERE driver_id = ? AND status = 'active' AND departs_at > ? AND seats_taken > 0",
            );
            $stmt->execute([$id, date('Y-m-d H:i:s')]);
            if ((int) $stmt->fetchColumn() > 0) {
                throw new DomainException('Há passageiros nas suas próximas caronas. Cancele-as antes de excluir a conta.');
            }
            $this->pdo->prepare(
                'UPDATE rides SET seats_taken = seats_taken - 1
                 WHERE id IN (SELECT ride_id FROM bookings WHERE passenger_id = ?)',
            )->execute([$id]);
            $this->pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        });
    }

    private function one(string $sql, string|int $param): ?User
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$param]);
        /** @var array<string, string|int|null>|false $row */
        $row = $stmt->fetch();

        return $row === false ? null : User::fromRow($row);
    }
}
