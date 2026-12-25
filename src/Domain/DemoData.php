<?php

declare(strict_types=1);

namespace IFCar\Domain;

use DateTimeImmutable;
use PDO;

/** Pessoas e caronas fictícias, com datas sempre a partir de agora. */
final readonly class DemoData
{
    public function __construct(private PDO $pdo)
    {
    }

    /** Repõe as caronas quando a demonstração está ficando vazia. */
    public function refill(): void
    {
        $rides = new Rides($this->pdo);
        if (count($rides->upcoming()) >= 5) {
            return;
        }
        $people = $this->people();
        $campus = 'IFSULDEMINAS Campus Muzambinho';
        $plan = [
            [0, $campus, 'Guaxupé, Rodoviária', '+2 hours', 4, 'Saio da guarita. Cabe mochila no porta-malas.', 3],
            [1, $campus, 'Poços de Caldas, Centro', '+3 hours', 3, 'Paro em Botelhos se alguém precisar.', 1],
            [2, 'Muzambinho, Praça Pedro de Alcântara', $campus, 'tomorrow 06:40', 4, 'Chego antes da primeira aula.', 2],
            [3, 'Guaxupé, Avenida Conde Ribeiro do Valle', $campus, 'tomorrow 06:20', 2, '', 2],
            [0, $campus, 'Monte Belo, Trevo', 'tomorrow 17:30', 4, 'Racho a gasolina com quem for.', 0],
            [4, $campus, 'Alfenas, Terminal', '+2 days 18:10', 3, 'Volto no domingo à noite.', 1],
            [1, 'Cabo Verde, Matriz', $campus, '+3 days 06:30', 3, '', 0],
            [2, $campus, 'São José do Rio Pardo, Centro', '+4 days 17:45', 4, 'Sem fumar no carro, por favor.', 1],
        ];
        foreach ($plan as [$driver, $from, $to, $when, $seats, $notes, $taken]) {
            $departsAt = new DateTimeImmutable($when);
            $departsAt = $departsAt->setTime((int) $departsAt->format('G'), intdiv((int) $departsAt->format('i'), 10) * 10);
            $id = $rides->create(
                $people[$driver]->id, $from, $to, $departsAt, $seats, (string) $people[$driver]->car, $notes,
            );
            for ($i = 1; $i <= $taken; $i++) {
                $rides->book($id, $people[($driver + $i) % count($people)]->id);
            }
        }
    }

    public function createVisitor(): int
    {
        $code = bin2hex(random_bytes(4));

        return (new Users($this->pdo))->create("Visitante $code", "visitante-$code@example.com", bin2hex(random_bytes(16)));
    }

    /** @return list<User> */
    private function people(): array
    {
        $users = new Users($this->pdo);
        $find = $this->pdo->prepare('SELECT id FROM users WHERE email = ?');
        $people = [];
        foreach ([
            ['Marina Alves', 'marina@example.com', 'Fiat Uno prata'],
            ['Rafael Teixeira', 'rafael@example.com', 'VW Gol branco'],
            ['Bianca Moreira', 'bianca@example.com', 'Chevrolet Onix vermelho'],
            ['Otávio Lemos', 'otavio@example.com', 'Ford Ka preto'],
            ['Helena Prado', 'helena@example.com', 'Hyundai HB20 cinza'],
        ] as [$name, $email, $car]) {
            $find->execute([$email]);
            $id = $find->fetchColumn();
            $find->closeCursor();
            $id = $id === false ? $users->create($name, $email, bin2hex(random_bytes(16)), null, $car) : (int) $id;
            $people[] = $users->find($id) ?? throw new \LogicException('Pessoa fictícia não encontrada.');
        }

        return $people;
    }
}
