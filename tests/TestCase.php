<?php

declare(strict_types=1);

namespace IFCar\Tests;

use DateTimeImmutable;
use IFCar\App;
use IFCar\Config;
use IFCar\Database;
use IFCar\Domain\Rides;
use IFCar\Domain\Users;
use IFCar\Http\Request;
use IFCar\Http\Response;
use IFCar\Http\Session;
use PDO;

/** Roda em SQLite por padrão, ou em PostgreSQL quando TEST_DATABASE_URL está definida. */
abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    protected PDO $pdo;
    protected Users $users;
    protected Rides $rides;
    protected Config $config;
    protected ArrayMailer $mailer;
    private string $sqlite;

    /** @var array<mixed> */
    protected array $session = [];

    protected function setUp(): void
    {
        date_default_timezone_set('America/Sao_Paulo');
        $this->sqlite = sys_get_temp_dir() . '/ifcar-test-' . bin2hex(random_bytes(6)) . '.sqlite';
        $this->config = new Config(getenv('TEST_DATABASE_URL') ?: null, $this->sqlite);
        $this->pdo = Database::connect($this->config);
        if ($this->config->databaseUrl !== null) {
            $this->pdo->exec('DROP TABLE IF EXISTS tokens, reports, bookings, rides, users, sessions, rate_limits');
        }
        Database::migrate($this->pdo);
        // Custo mínimo só para criar pessoas depressa; o login via HTTP usa o custo real.
        $this->users = new Users($this->pdo, bcryptCost: 4);
        $this->rides = new Rides($this->pdo);
        $this->session = [];
        $this->mailer = new ArrayMailer();
    }

    protected function tearDown(): void
    {
        unset($this->pdo, $this->users, $this->rides);
        @unlink($this->sqlite);
    }

    protected function user(string $name = 'Ana Souza', ?string $phone = null): int
    {
        $id = $this->users->create($name, bin2hex(random_bytes(5)) . '@example.com', 'senha-segura', $phone, 'Gol branco');
        $this->users->verify($id);

        return $id;
    }

    protected function ride(int $driver, int $seats = 2, string $from = 'Guarita', string $to = 'Rodoviária', string $when = '+1 day'): int
    {
        return $this->rides->create($driver, $from, $to, new DateTimeImmutable($when), $seats, 'Gol branco');
    }

    protected function seatsTaken(int $ride): int
    {
        return $this->rides->find($ride)->seatsTaken ?? -1;
    }

    protected function get(string $path, string $query = '', ?Config $config = null): Response
    {
        parse_str($query, $params);

        return $this->send(new Request('GET', $path, $params), $config);
    }

    /** @param array<string, string> $data */
    protected function post(string $path, array $data = [], ?Config $config = null): Response
    {
        $session = new Session($this->session);

        return $this->send(new Request('POST', $path, [], ['_csrf' => $session->csrfToken()] + $data), $config);
    }

    protected function send(Request $request, ?Config $config = null): Response
    {
        return (new App($this->pdo, $config ?? $this->config, new Session($this->session), $this->mailer))->handle($request);
    }

    protected function loginAs(int $id): void
    {
        $this->session = [];
        (new Session($this->session))->login($id, $this->users->find($id)?->sessionStamp() ?? '');
    }
}
