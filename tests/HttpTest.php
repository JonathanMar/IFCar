<?php

declare(strict_types=1);

namespace IFCar\Tests;

use DateTimeImmutable;
use IFCar\Config;
use IFCar\Http\DatabaseSessionHandler;
use IFCar\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;

final class HttpTest extends TestCase
{
    public function testCadastroPublicacaoEReservaDePontaAPonta(): void
    {
        $response = $this->post('/cadastro', [
            'name' => 'Marina Alves', 'email' => 'Marina@Example.com', 'phone' => '(35) 99999-0000', 'password' => 'senha-segura', 'terms' => '1',
        ]);
        self::assertSame('/confirmar-email', $response->headers['Location']);
        $this->users->verify($this->users->findByEmail('marina@example.com')->id ?? 0);

        $response = $this->post('/caronas/nova', $this->rideForm());
        self::assertMatchesRegularExpression('#^/caronas/\d+$#', $response->headers['Location']);
        $path = $response->headers['Location'];

        $this->loginAs($this->user('Rafael Teixeira'));
        self::assertStringContainsString('De Guarita', $this->get('/caronas', 'de=Guarita')->body);
        self::assertStringNotContainsString('marina@example.com', $this->get($path)->body);

        self::assertSame(303, $this->post("$path/reservar")->status);
        $body = $this->get($path)->body;
        self::assertStringContainsString('marina@example.com', $body);
        self::assertStringContainsString('wa.me/5535999990000', $body);
        self::assertStringContainsString('De Guarita', $this->get('/minhas-viagens')->body);
    }

    public function testTelefoneInformadoAoReservarFicaNoPerfilEChegaAQuemDirige(): void
    {
        $driver = $this->user();
        $ride = $this->ride($driver);
        $passenger = $this->user('Bianca Moreira');
        $this->loginAs($passenger);
        self::assertStringContainsString('name="phone"', $this->get("/caronas/$ride")->body);

        $invalid = $this->post("/caronas/$ride/reservar", ['phone' => '9999']);
        self::assertSame(422, $invalid->status);
        self::assertStringContainsString('Informe o telefone com DDD', $invalid->body);
        self::assertSame([], $this->rides->passengers($ride));

        self::assertSame(303, $this->post("/caronas/$ride/reservar", ['phone' => '+55 35 98888-0000'])->status);
        self::assertSame('35988880000', $this->users->find($passenger)?->phone);
        self::assertStringNotContainsString('name="phone"', $this->get('/caronas/nova')->body);

        $this->loginAs($driver);
        self::assertStringContainsString('tel:+5535988880000', $this->get("/caronas/$ride")->body);
    }

    public function testTelefoneSalvoNaoMudaAoReservarESemTelefoneTambemReserva(): void
    {
        $ride = $this->ride($this->user());
        $saved = $this->user('Bianca Moreira', '35977770000');
        $this->loginAs($saved);
        $this->post("/caronas/$ride/reservar", ['phone' => '35988880000']);
        self::assertSame('35977770000', $this->users->find($saved)?->phone);

        $none = $this->user('Rafael Teixeira');
        $this->loginAs($none);
        self::assertSame(303, $this->post("/caronas/$ride/reservar")->status);
        self::assertNull($this->users->find($none)?->phone);
    }

    public function testEstilosTemVersaoNoEndereco(): void
    {
        $hash = substr((string) md5_file(__DIR__ . '/../public/assets/app.css'), 0, 8);
        self::assertStringContainsString("/assets/app.css?v=$hash", $this->get('/entrar')->body);
    }

    public function testLoginUsaAMesmaMensagemParaContaInexistenteESenhaErrada(): void
    {
        $this->users->create('Ana Souza', 'ana@example.com', 'senha-segura');
        $wrong = $this->post('/entrar', ['email' => 'ana@example.com', 'password' => 'errada-errada']);
        $missing = $this->post('/entrar', ['email' => 'ninguem@example.com', 'password' => 'errada-errada']);
        self::assertSame(422, $wrong->status);
        self::assertStringContainsString('E-mail ou senha incorretos.', $wrong->body);
        self::assertStringContainsString('E-mail ou senha incorretos.', $missing->body);

        self::assertSame('/caronas', $this->post('/entrar', ['email' => 'ANA@example.com', 'password' => 'senha-segura'])->headers['Location']);
    }

    public function testBloqueiaTentativasRepetidasDeLogin(): void
    {
        for ($i = 0; $i < 8; $i++) {
            self::assertSame(422, $this->post('/entrar', ['email' => 'ana@example.com', 'password' => 'x'])->status);
        }
        self::assertSame(429, $this->post('/entrar', ['email' => 'ana@example.com', 'password' => 'x'])->status);
    }

    public function testTodoPostExigeCsrf(): void
    {
        $driver = $this->user();
        $ride = $this->ride($driver);
        $this->loginAs($driver);
        foreach (['/sair', '/caronas/nova', "/caronas/$ride/cancelar", '/perfil', '/perfil/excluir'] as $path) {
            self::assertSame(403, $this->send(new Request('POST', $path))->status, $path);
        }
        self::assertFalse($this->rides->find($ride)?->cancelled);
    }

    #[DataProvider('privatePaths')]
    public function testRotasPrivadasPedemLogin(string $path): void
    {
        self::assertSame('/entrar', $this->get($path)->headers['Location'] ?? null);
    }

    /** @return list<array{string}> */
    public static function privatePaths(): array
    {
        return [['/caronas'], ['/caronas/nova'], ['/caronas/1'], ['/minhas-viagens'], ['/perfil']];
    }

    public function testSoQuemDirigeCancelaEVePassageiros(): void
    {
        $driver = $this->user();
        $ride = $this->ride($driver);
        $passenger = $this->user('Bianca Moreira');
        $this->rides->book($ride, $passenger);

        $this->loginAs($this->user());
        self::assertSame(403, $this->post("/caronas/$ride/cancelar")->status);
        self::assertStringNotContainsString('Bianca Moreira', $this->get("/caronas/$ride")->body);

        $this->loginAs($driver);
        self::assertStringContainsString('Bianca Moreira', $this->get("/caronas/$ride")->body);
        $this->post("/caronas/$ride/cancelar");
        self::assertTrue($this->rides->find($ride)?->cancelled);
    }

    public function testEscapaHtmlEnviadoPorUsuarios(): void
    {
        $driver = $this->user('<script>alert(1)</script>');
        $ride = $this->ride($driver, to: '"><img src=x onerror=alert(1)>');
        $this->loginAs($this->user());
        foreach (['/caronas', "/caronas/$ride"] as $path) {
            $body = $this->get($path)->body;
            self::assertStringNotContainsString('<script>alert', $body);
            self::assertStringNotContainsString('<img src=x', $body);
            self::assertStringContainsString('&lt;script&gt;', $body);
        }
    }

    /** @param array<string, string> $change */
    #[DataProvider('invalidRides')]
    public function testValidaCarona(array $change, string $message): void
    {
        $this->loginAs($this->user());
        $response = $this->post('/caronas/nova', $change + $this->rideForm());
        self::assertSame(422, $response->status);
        self::assertStringContainsString($message, $response->body);
        self::assertCount(0, $this->rides->upcoming());
    }

    /** @return array<string, array{array<string, string>, string}> */
    public static function invalidRides(): array
    {
        return [
            'passada' => [['date' => '2023-11-07'], 'ainda não passou'],
            'data impossível' => [['date' => '2027-02-31'], 'Informe o dia'],
            'muito distante' => [['date' => (new DateTimeImmutable('+10 days'))->format('Y-m-d')], 'próximos 7 dias'],
            'sem vagas' => [['seats' => '0'], 'de 1 a 6 vagas'],
            'vagas demais' => [['seats' => '99'], 'de 1 a 6 vagas'],
            'sem destino' => [['destination' => ''], 'Escolha na lista para onde'],
            'mesmo lugar' => [['origin' => 'Rodoviária'], 'diferente da saída'],
            'lugar fora da lista' => [['origin' => 'Guaxupé'], 'Escolha na lista de onde'],
            'outro ponto sem dizer qual' => [['origin' => 'Outro ponto do campus'], 'Diga aqui qual é o ponto'],
            'sem passar pelo campus' => [['origin' => 'Igreja Matriz'], 'sair do campus ou chegar nele'],
        ];
    }

    public function testRestringeCadastroAoDominioInstitucional(): void
    {
        $config = new Config($this->config->databaseUrl, $this->config->sqlitePath, ['campus.edu.br']);
        $form = ['name' => 'Ana Souza', 'password' => 'senha-segura', 'terms' => '1'];
        self::assertSame(422, $this->post('/cadastro', $form + ['email' => 'ana@gmail.com'], $config)->status);
        self::assertSame(422, $this->post('/cadastro', $form + ['email' => 'ana@falsocampus.edu.br'], $config)->status);
        self::assertSame(303, $this->post('/cadastro', $form + ['email' => 'ana@campus.edu.br'], $config)->status);
    }

    public function testVisitanteSoExisteNaDemonstracao(): void
    {
        self::assertSame(404, $this->post('/visitante')->status);
        $demo = new Config($this->config->databaseUrl, $this->config->sqlitePath, demo: true);
        self::assertSame('/caronas', $this->post('/visitante', [], $demo)->headers['Location']);
        self::assertStringContainsString('De Guarita', $this->get('/caronas', '', $demo)->body);
    }

    public function testErrosECabecalhosDeSeguranca(): void
    {
        self::assertSame(404, $this->get('/nao-existe')->status);
        self::assertSame(405, $this->get('/sair')->status);
        self::assertSame('ok', $this->get('/saude')->body);
        $headers = $this->get('/')->allHeaders(https: true);
        self::assertStringContainsString("default-src 'self'", $headers['Content-Security-Policy']);
        self::assertArrayHasKey('Strict-Transport-Security', $headers);
    }

    public function testSessaoFicaNoBancoComIdProtegido(): void
    {
        $handler = new DatabaseSessionHandler($this->pdo);
        self::assertFalse($handler->validateId('abc'));
        $handler->write('abc', "dados\0binários");
        self::assertTrue($handler->validateId('abc'));
        self::assertSame("dados\0binários", $handler->read('abc'));
        $stmt = $this->pdo->prepare('SELECT id FROM sessions');
        $stmt->execute();
        self::assertSame(hash('sha256', 'abc'), $stmt->fetchColumn());
        $handler->destroy('abc');
        self::assertSame('', $handler->read('abc'));
    }

    /** @return array<string, string> */
    private function rideForm(): array
    {
        return [
            'origin' => 'Guarita', 'destination' => 'Rodoviária', 'car' => 'Gol branco', 'notes' => '', 'seats' => '3',
            'date' => (new DateTimeImmutable('+2 days'))->format('Y-m-d'), 'time' => '18:30',
        ];
    }
}
