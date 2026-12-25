<?php

declare(strict_types=1);

namespace IFCar\Tests;

use IFCar\Database;
use IFCar\Domain\DemoData;
use IFCar\Domain\DomainException;
use IFCar\Domain\Places;
use IFCar\Domain\Rides;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;

final class RidesTest extends TestCase
{
    /** O IFCar de 2023 gravava em uma carona o contador de outra. */
    public function testReservaAlteraSomenteACaronaEscolhida(): void
    {
        $driver = $this->user();
        $first = $this->ride($driver);
        $second = $this->ride($driver);
        $this->rides->book($second, $this->user());

        self::assertSame(0, $this->seatsTaken($first));
        self::assertSame(1, $this->seatsTaken($second));
    }

    public function testRecusaReservaRepetidaSemConsumirVaga(): void
    {
        $ride = $this->ride($this->user());
        $passenger = $this->user();
        $this->rides->book($ride, $passenger);
        try {
            $this->rides->book($ride, $passenger);
            self::fail('Aceitou a mesma pessoa duas vezes.');
        } catch (DomainException $e) {
            self::assertStringContainsString('já tem vaga', $e->getMessage());
        }
        self::assertSame(1, $this->seatsTaken($ride));
    }

    public function testRecusaLotadaPropriaPassadaECancelada(): void
    {
        $driver = $this->user();
        $full = $this->ride($driver, seats: 1);
        $this->rides->book($full, $this->user());
        $past = $this->ride($driver, when: '-1 hour');
        $cancelled = $this->ride($driver);
        $this->rides->cancel($cancelled, $driver);

        $other = $this->user();
        foreach ([[$full, $other], [$past, $other], [$cancelled, $other], [$this->ride($driver), $driver]] as [$ride, $user]) {
            try {
                $this->rides->book($ride, $user);
                self::fail("Aceitou reserva indevida na carona $ride.");
            } catch (DomainException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testDesistirDevolveAVagaUmaUnicaVez(): void
    {
        $ride = $this->ride($this->user());
        $passenger = $this->user();
        $this->rides->book($ride, $this->user());
        $this->rides->book($ride, $passenger);
        $this->rides->unbook($ride, $passenger);
        self::assertSame(1, $this->seatsTaken($ride));

        $this->expectException(DomainException::class);
        $this->rides->unbook($ride, $passenger);
    }

    #[RequiresPhpExtension('pcntl')]
    public function testUltimaVagaDisputadaPorOitoProcessos(): void
    {
        $ride = $this->ride($this->user(), seats: 1);
        $passengers = array_map(fn (): int => $this->user(), range(1, 8));
        $start = microtime(true) + 0.3;
        // Conexões abertas não podem ser herdadas pelos processos filhos.
        unset($this->pdo, $this->users, $this->rides);

        $children = [];
        foreach ($passengers as $passenger) {
            $pid = pcntl_fork();
            if ($pid === 0) {
                $code = 2;
                try {
                    $rides = new Rides(Database::connect($this->config));
                    usleep(max(0, (int) (($start - microtime(true)) * 1_000_000)));
                    $rides->book($ride, $passenger);
                    $code = 0;
                } catch (DomainException) {
                    $code = 1;
                } finally {
                    // Encerra sem executar o PHPUnit herdado do processo pai.
                    pcntl_exec('/bin/sh', ['-c', "exit $code"]);
                }
            }
            $children[] = $pid;
        }
        $codes = [];
        foreach ($children as $pid) {
            pcntl_waitpid($pid, $status);
            $codes[] = pcntl_wexitstatus($status);
        }
        sort($codes);
        self::assertSame([0, 1, 1, 1, 1, 1, 1, 1], $codes);

        $this->pdo = Database::connect($this->config);
        $this->rides = new Rides($this->pdo);
        self::assertSame(1, $this->seatsTaken($ride));
        self::assertCount(1, $this->rides->passengers($ride));
    }

    public function testFiltraPorSaidaDestinoEDia(): void
    {
        $driver = $this->user();
        $this->ride($driver, from: 'Guarita', to: 'Biblioteca Monteiro Lobato');
        $this->ride($driver, from: 'Biblioteca Monteiro Lobato', to: 'Rodoviária');
        $tomorrow = (new \DateTimeImmutable('+1 day'))->format('Y-m-d');

        self::assertCount(1, $this->rides->upcoming(from: 'Biblioteca Monteiro Lobato'));
        self::assertCount(1, $this->rides->upcoming(to: 'Biblioteca Monteiro Lobato'));
        self::assertCount(0, $this->rides->upcoming(from: 'Rodoviária', to: 'Guarita'));
        self::assertCount(0, $this->rides->upcoming(from: "' OR 1=1 --"));
        self::assertCount(2, $this->rides->upcoming(date: $tomorrow));
        self::assertCount(0, $this->rides->upcoming(date: '2023-11-07'));
    }

    public function testPontosSaoUnicosECabemNoBanco(): void
    {
        $places = array_merge(...array_values(Places::groups()));
        self::assertSame($places, array_unique($places));
        foreach ($places as $place) {
            self::assertLessThanOrEqual(80, mb_strlen($place), $place);
        }
        self::assertTrue(Places::onCampus('Refeitório'));
        self::assertFalse(Places::onCampus('Rodoviária'));
        self::assertFalse(Places::exists('Entrada e serviços'));
    }

    public function testExcluirContaDevolveVagasEProtegePassageiros(): void
    {
        $driver = $this->user();
        $passenger = $this->user();
        $ride = $this->ride($driver);
        $this->rides->book($ride, $passenger);
        try {
            $this->users->delete($driver);
            self::fail('Excluiu motorista com passageiros.');
        } catch (DomainException) {
        }
        $this->users->delete($passenger);
        self::assertNull($this->users->find($passenger));
        self::assertSame(0, $this->seatsTaken($ride));
        $this->users->delete($driver);
        self::assertNull($this->rides->find($ride));
    }

    public function testDemonstracaoNaoDuplicaCaronas(): void
    {
        $demo = new DemoData($this->pdo);
        $demo->refill();
        $count = count($this->rides->upcoming());
        $demo->refill();
        self::assertGreaterThanOrEqual(7, $count);
        self::assertCount($count, $this->rides->upcoming());
        foreach ($this->rides->upcoming() as $ride) {
            self::assertTrue(Places::exists($ride->origin) && Places::exists($ride->destination));
            self::assertTrue(Places::onCampus($ride->origin) || Places::onCampus($ride->destination));
        }
    }
}
