<?php

declare(strict_types=1);

namespace IFCar\Tests;

use DateTimeImmutable;
use IFCar\Config;
use IFCar\Domain\Reports;
use IFCar\Domain\Retention;
use IFCar\Domain\Tokens;

/** Recuperação de senha, confirmação de e-mail, avisos, denúncias e descarte de dados. */
final class AccountTest extends TestCase
{
    public function testRecuperaASenhaEEncerraAsOutrasSessoes(): void
    {
        $id = $this->users->create('Ana Souza', 'ana@example.com', 'senha-antiga');
        $this->loginAs($id);
        $otherDevice = $this->session;
        $this->session = [];

        self::assertStringContainsString('ana@example.com', $this->post('/esqueci-a-senha', ['email' => 'ANA@example.com'])->body);
        self::assertSame('ana@example.com', $this->mailer->sent[0]['to']);
        $token = $this->tokenFromMail();
        self::assertStringContainsString('Criar nova senha', $this->get('/redefinir-senha', "token=$token")->body);

        self::assertSame(422, $this->post('/redefinir-senha', ['token' => $token, 'password' => 'curta'])->status);
        self::assertSame('/entrar', $this->post('/redefinir-senha', ['token' => $token, 'password' => 'senha-nova-1'])->headers['Location']);
        self::assertSame(410, $this->post('/redefinir-senha', ['token' => $token, 'password' => 'senha-nova-2'])->status);
        self::assertStringContainsString('foi alterada', end($this->mailer->sent)['subject'] ?? '');

        self::assertSame(422, $this->post('/entrar', ['email' => 'ana@example.com', 'password' => 'senha-antiga'])->status);
        self::assertSame(303, $this->post('/entrar', ['email' => 'ana@example.com', 'password' => 'senha-nova-1'])->status);
        $this->session = $otherDevice;
        self::assertSame('/entrar', $this->get('/perfil')->headers['Location']);
    }

    public function testRecuperacaoNaoRevelaSeAContaExisteELimitaPedidos(): void
    {
        $this->users->create('Ana Souza', 'ana@example.com', 'senha-segura');
        $known = $this->post('/esqueci-a-senha', ['email' => 'ana@example.com']);
        $unknown = $this->post('/esqueci-a-senha', ['email' => 'eva@example.com']);
        self::assertSame($known->status, $unknown->status);
        self::assertSame(str_replace('ana@', 'eva@', $known->body), $unknown->body);
        self::assertCount(1, $this->mailer->sent);

        $this->post('/esqueci-a-senha', ['email' => 'ana@example.com']);
        $this->post('/esqueci-a-senha', ['email' => 'ana@example.com']);
        self::assertSame(429, $this->post('/esqueci-a-senha', ['email' => 'ana@example.com'])->status);
    }

    public function testLinksExpiramNaoSeMisturamEFicamProtegidosNoBanco(): void
    {
        $id = $this->user();
        $tokens = new Tokens($this->pdo);
        $first = $tokens->issue($id, Tokens::RESET);
        $second = $tokens->issue($id, Tokens::RESET);
        self::assertFalse($tokens->isValid($first, Tokens::RESET));
        self::assertNull($tokens->consume($second, Tokens::CONFIRM));
        $stmt = $this->pdo->prepare('SELECT id FROM tokens');
        $stmt->execute();
        self::assertSame(hash('sha256', $second), $stmt->fetchColumn());
        $stmt->closeCursor();
        $this->pdo->prepare('UPDATE tokens SET expires_at = ?')->execute([time()]);
        self::assertNull($tokens->consume($second, Tokens::RESET));
    }

    public function testSemConfirmarOEmailNaoReservaNemOferece(): void
    {
        $ride = $this->ride($this->user());
        $this->register();
        self::assertStringContainsString('Falta confirmar', $this->get('/caronas')->body);
        self::assertSame('/confirmar-email', $this->get('/caronas/nova')->headers['Location']);
        self::assertSame('/confirmar-email', $this->post('/caronas/nova')->headers['Location']);
        self::assertSame('/confirmar-email', $this->post("/caronas/$ride/reservar")->headers['Location']);
        self::assertSame(0, $this->seatsTaken($ride));

        $token = $this->tokenFromMail();
        // Só abrir o link não confirma: leitores de e-mail fazem isso sozinhos.
        self::assertSame(200, $this->get('/confirmar-email/link', "token=$token")->status);
        self::assertSame('/confirmar-email', $this->post("/caronas/$ride/reservar")->headers['Location']);
        self::assertSame('/caronas', $this->post('/confirmar-email/link', ['token' => $token])->headers['Location']);
        $this->post("/caronas/$ride/reservar");
        self::assertSame(1, $this->seatsTaken($ride));
    }

    public function testCorrigeEmailDigitadoErradoEInvalidaOLinkAntigo(): void
    {
        $this->user();
        $this->users->create('Outra Pessoa', 'ocupado@example.com', 'senha-segura');
        $this->register('errado@example.com');
        $old = $this->tokenFromMail();
        $this->post('/confirmar-email', ['email' => 'ocupado@example.com']);
        self::assertStringContainsString('Já existe uma conta', $this->get('/confirmar-email')->body);

        $this->post('/confirmar-email', ['email' => 'certo@example.com']);
        self::assertSame('certo@example.com', end($this->mailer->sent)['to'] ?? '');
        self::assertSame(410, $this->post('/confirmar-email/link', ['token' => $old])->status);
        self::assertSame(303, $this->post('/confirmar-email/link', ['token' => $this->tokenFromMail()])->status);
        self::assertTrue($this->users->findByEmail('certo@example.com')?->verified);
    }

    public function testCadastroExigeAceiteEContinuaValendoSeOEmailFalhar(): void
    {
        $form = ['name' => 'Ana Souza', 'email' => 'ana@example.com', 'password' => 'senha-segura'];
        self::assertStringContainsString('preciso aceitar os termos', $this->post('/cadastro', $form)->body);
        self::assertNull($this->users->findByEmail('ana@example.com'));
        $this->mailer->fails = true;
        self::assertSame('/confirmar-email', $this->post('/cadastro', $form + ['terms' => '1'])->headers['Location']);
        self::assertStringContainsString('Não conseguimos enviar', $this->get('/confirmar-email')->body);
    }

    public function testTrocaDeSenhaPedeAAtualEMantemSoEsteAparelho(): void
    {
        $id = $this->user();
        $this->loginAs($id);
        $otherDevice = $this->session;
        self::assertStringContainsString('não confere', $this->post('/perfil/senha', ['current' => 'errada-errada', 'password' => 'senha-nova-1'])->body);
        self::assertSame('/perfil', $this->post('/perfil/senha', ['current' => 'senha-segura', 'password' => 'senha-nova-1'])->headers['Location']);
        self::assertSame(200, $this->get('/perfil')->status);
        $this->session = $otherDevice;
        self::assertSame(303, $this->get('/perfil')->status);
    }

    public function testAvisaReservaDesistenciaECancelamento(): void
    {
        $driver = $this->user();
        $passenger = $this->user('Bianca Moreira', '35988880000');
        $ride = $this->ride($driver);
        $this->loginAs($passenger);
        $this->post("/caronas/$ride/reservar");
        $this->post("/caronas/$ride/desistir");
        $this->post("/caronas/$ride/reservar");
        $this->loginAs($driver);
        $this->post("/caronas/$ride/cancelar");

        self::assertSame(
            ['Bianca Moreira reservou vaga na sua carona', 'Bianca Moreira desistiu da vaga', 'Bianca Moreira reservou vaga na sua carona', 'Sua carona foi cancelada'],
            array_column($this->mailer->sent, 'subject'),
        );
        self::assertSame($this->users->find($driver)?->email, $this->mailer->sent[0]['to']);
        self::assertSame($this->users->find($passenger)?->email, $this->mailer->sent[3]['to']);
        self::assertStringContainsString("http://localhost:8000/caronas/$ride", $this->mailer->sent[0]['text']);
        self::assertStringNotContainsString('35988880000', implode('', array_column($this->mailer->sent, 'text')));
    }

    public function testFalhaDeEmailNaoDesfazAReserva(): void
    {
        $ride = $this->ride($this->user());
        $this->loginAs($this->user());
        $this->mailer->fails = true;
        self::assertSame(303, $this->post("/caronas/$ride/reservar")->status);
        self::assertSame(1, $this->seatsTaken($ride));
    }

    public function testSoParticipantesDenunciamESoQuemAdministraVe(): void
    {
        [$driver, $passenger, $stranger, $admin] = [$this->user('Davi Motorista'), $this->user('Bianca Moreira'), $this->user(), $this->user()];
        $config = $this->adminConfig($admin);
        $ride = $this->ride($driver);
        $this->rides->book($ride, $passenger);
        $form = ['person' => (string) $driver, 'reason' => 'direcao', 'details' => 'Passou do limite de velocidade.'];

        $this->loginAs($stranger);
        self::assertSame(403, $this->post("/caronas/$ride/denunciar", $form, $config)->status);
        self::assertSame(404, $this->get('/admin', '', $config)->status);

        $this->loginAs($passenger);
        self::assertSame(422, $this->post("/caronas/$ride/denunciar", ['person' => (string) $stranger] + $form, $config)->status);
        self::assertSame(303, $this->post("/caronas/$ride/denunciar", $form, $config)->status);
        self::assertSame($this->users->find($admin)?->email, $this->mailer->sent[0]['to']);
        self::assertStringNotContainsString('velocidade', $this->mailer->sent[0]['text']);
        self::assertSame(404, $this->post("/admin/pessoas/$driver/suspender", [], $config)->status);

        $this->loginAs($admin);
        self::assertStringContainsString('Passou do limite', $this->get('/admin', '', $config)->body);
        $report = (int) (new Reports($this->pdo))->open()[0]['id'];
        $this->post("/admin/denuncias/$report/arquivar", [], $config);
        self::assertSame([], (new Reports($this->pdo))->open());
    }

    public function testSuspensaoDerrubaASessaoCancelaCaronasEDevolveVagas(): void
    {
        [$bad, $passenger, $other, $admin] = [$this->user(), $this->user(), $this->user(), $this->user()];
        $config = $this->adminConfig($admin);
        $driven = $this->ride($bad);
        $ridden = $this->ride($other);
        $this->rides->book($driven, $passenger);
        $this->rides->book($ridden, $bad);
        $this->loginAs($bad);
        $badSession = $this->session;

        $this->loginAs($admin);
        self::assertSame(403, $this->post("/admin/pessoas/$admin/suspender", [], $config)->status);
        $this->post("/admin/pessoas/$bad/suspender", [], $config);
        self::assertTrue($this->rides->find($driven)?->cancelled);
        self::assertSame(0, $this->seatsTaken($ridden));
        self::assertSame([$this->users->find($passenger)?->email], array_column($this->mailer->sent, 'to'));

        $this->session = $badSession;
        self::assertSame('/entrar', $this->get('/perfil')->headers['Location']);
        $email = $this->users->find($bad)->email ?? '';
        self::assertSame(403, $this->post('/entrar', ['email' => $email, 'password' => 'senha-segura'])->status);

        $this->loginAs($admin);
        $this->post("/admin/pessoas/$bad/reativar", [], $config);
        self::assertFalse($this->users->find($bad)?->suspended);
    }

    public function testDescartaDadosAntigosEMantemOsAtuais(): void
    {
        $driver = $this->user();
        $old = $this->ride($driver, when: '-91 days');
        $recent = $this->ride($driver, when: '-10 days');
        $pending = $this->users->create('Conta Parada', 'parada@example.com', 'senha-segura');
        $new = $this->users->create('Conta Nova', 'nova@example.com', 'senha-segura');
        $this->pdo->prepare('UPDATE users SET created_at = ? WHERE id IN (?, ?)')
            ->execute([(new DateTimeImmutable('-8 days'))->format('Y-m-d H:i:s'), $pending, $driver]);
        (new Retention($this->pdo))->run();

        self::assertNull($this->rides->find($old));
        self::assertNotNull($this->rides->find($recent));
        self::assertNull($this->users->find($pending));
        self::assertNotNull($this->users->find($new));
        self::assertNotNull($this->users->find($driver));
    }

    public function testDemonstracaoIgnoraOBancoReal(): void
    {
        putenv('APP_DEMO=1');
        putenv('DATABASE_URL=postgresql://real');
        try {
            self::assertNull(Config::fromEnv(sys_get_temp_dir())->databaseUrl);
        } finally {
            putenv('APP_DEMO');
            putenv('DATABASE_URL');
        }
    }

    public function testPaginasPublicasDeTermosEPrivacidade(): void
    {
        self::assertStringContainsString('não presta serviço de transporte', $this->get('/termos')->body);
        self::assertStringContainsString('90 dias', $this->get('/privacidade')->body);
    }

    private function register(string $email = 'nova@example.com'): void
    {
        $this->post('/cadastro', ['name' => 'Ana Souza', 'email' => $email, 'password' => 'senha-segura', 'terms' => '1']);
    }

    private function tokenFromMail(): string
    {
        $text = end($this->mailer->sent)['text'] ?? '';
        self::assertSame(1, preg_match('/token=([0-9a-f]{64})/', $text, $match));

        return $match[1] ?? '';
    }

    private function adminConfig(int $id): Config
    {
        return new Config($this->config->databaseUrl, $this->config->sqlitePath, adminEmails: [$this->users->find($id)->email ?? '']);
    }
}
