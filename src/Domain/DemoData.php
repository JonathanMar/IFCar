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
        $gate = 'Guarita';
        $food = 'Refeitório';
        $library = 'Biblioteca Monteiro Lobato';
        $h = 'Prédio Pedagógico H';
        $center = 'Centro da cidade';
        $busStation = 'Rodoviária';
        $vet = 'Prédio da Medicina Veterinária';
        $plan = [
            [0, $gate, $food, '+15 minutes', 4, 'Passo na guarita e desço direto.', 2],
            [1, $food, $center, '+30 minutes', 3, 'Saio logo depois de comer.', 1],
            [2, $h, $gate, '+45 minutes', 4, '', 0],
            [3, $center, $gate, '+80 minutes', 2, 'Espero na frente da praça.', 2],
            [4, $library, $busStation, '+2 hours', 3, 'Dá tempo de pegar o ônibus da noite.', 1],
            [2, $center, $h, 'tomorrow 06:40', 4, 'Chego antes da primeira aula.', 2],
            [0, $gate, $vet, 'tomorrow 07:00', 4, '', 1],
            [1, $food, $center, 'tomorrow 12:40', 4, 'Volto para o campus às 13:30.', 0],
            [4, $vet, $food, 'tomorrow 11:20', 3, '', 1],
            [3, 'CeCAES (Educação Física)', $food, 'tomorrow 11:40', 3, 'Espero no portão.', 0],
        ];
        $known = array_map(static fn (Ride $r): string => $r->origin . $r->destination . $r->departsAt->format('c'), $rides->upcoming());
        foreach ($plan as [$driver, $from, $to, $when, $seats, $notes, $taken]) {
            $departsAt = new DateTimeImmutable($when);
            $departsAt = $departsAt->setTime((int) $departsAt->format('G'), intdiv((int) $departsAt->format('i'), 5) * 5);
            if (in_array($from . $to . $departsAt->format('c'), $known, true)) {
                continue;
            }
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
        // DDD 00 não existe: os botões de contato da demonstração nunca chegam a alguém de verdade.
        foreach ([
            ['Marina Alves', 'marina@example.com', '00900000001', 'Fiat Uno prata'],
            ['Rafael Teixeira', 'rafael@example.com', '00900000002', 'VW Gol branco'],
            ['Bianca Moreira', 'bianca@example.com', '00900000003', 'Chevrolet Onix vermelho'],
            ['Otávio Lemos', 'otavio@example.com', '00900000004', 'Ford Ka preto'],
            ['Helena Prado', 'helena@example.com', '00900000005', 'Hyundai HB20 cinza'],
        ] as [$name, $email, $phone, $car]) {
            $find->execute([$email]);
            $id = $find->fetchColumn();
            $find->closeCursor();
            $id = $id === false ? $users->create($name, $email, bin2hex(random_bytes(16)), $phone, $car) : (int) $id;
            $people[] = $users->find($id) ?? throw new \LogicException('Pessoa fictícia não encontrada.');
        }

        return $people;
    }
}
