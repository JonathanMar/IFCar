<?php

declare(strict_types=1);

namespace IFCar;

use IFCar\Controllers\AccountController;
use IFCar\Controllers\AuthController;
use IFCar\Controllers\RideController;
use IFCar\Domain\DomainException;
use IFCar\Domain\User;
use IFCar\Domain\Users;
use IFCar\Http\HttpException;
use IFCar\Http\Request;
use IFCar\Http\Response;
use IFCar\Http\Session;
use PDO;

/** Recebe uma requisição e devolve uma resposta. Não toca em superglobais, o que permite testar por inteiro. */
final class App
{
    private const PUBLIC = false;
    private const PRIVATE = true;

    public readonly ?User $user;

    public function __construct(
        public readonly PDO $pdo,
        public readonly Config $config,
        public readonly Session $session,
    ) {
        $id = $session->userId();
        $this->user = $id === null ? null : (new Users($pdo))->find($id);
    }

    public function handle(Request $request): Response
    {
        try {
            return $this->dispatch($request);
        } catch (HttpException $e) {
            return $this->error($e->status, $e->getMessage());
        } catch (DomainException $e) {
            $this->session->flash($e->getMessage(), 'erro');

            return Response::redirect(preg_match('#^/caronas/\d+#', $request->path, $m) === 1 ? $m[0] : '/perfil');
        } catch (\Throwable $e) {
            // O detalhe vai só para o log; a pessoa recebe uma mensagem genérica.
            error_log((string) $e);

            return $this->error(500, 'Algo falhou do nosso lado. Tente de novo em alguns instantes.');
        }
    }

    private function dispatch(Request $request): Response
    {
        $method = $request->method === 'HEAD' ? 'GET' : $request->method;
        $auth = new AuthController($this);
        $rides = new RideController($this);
        $account = new AccountController($this);

        $routes = [
            ['GET', '/', self::PUBLIC, $rides->home(...)],
            ['GET', '/saude', self::PUBLIC, $this->health(...)],
            ['GET', '/entrar', self::PUBLIC, $auth->loginForm(...)],
            ['POST', '/entrar', self::PUBLIC, $auth->login(...)],
            ['POST', '/visitante', self::PUBLIC, $auth->visitor(...)],
            ['GET', '/cadastro', self::PUBLIC, $auth->registerForm(...)],
            ['POST', '/cadastro', self::PUBLIC, $auth->register(...)],
            ['POST', '/sair', self::PRIVATE, $auth->logout(...)],
            ['GET', '/caronas', self::PRIVATE, $rides->index(...)],
            ['GET', '/caronas/nova', self::PRIVATE, $rides->createForm(...)],
            ['POST', '/caronas/nova', self::PRIVATE, $rides->create(...)],
            ['GET', '/caronas/{id}', self::PRIVATE, $rides->show(...)],
            ['POST', '/caronas/{id}/reservar', self::PRIVATE, $rides->book(...)],
            ['POST', '/caronas/{id}/desistir', self::PRIVATE, $rides->unbook(...)],
            ['POST', '/caronas/{id}/cancelar', self::PRIVATE, $rides->cancel(...)],
            ['GET', '/minhas-viagens', self::PRIVATE, $rides->mine(...)],
            ['GET', '/perfil', self::PRIVATE, $account->form(...)],
            ['POST', '/perfil', self::PRIVATE, $account->update(...)],
            ['POST', '/perfil/excluir', self::PRIVATE, $account->delete(...)],
        ];

        $pathExists = false;
        foreach ($routes as [$verb, $pattern, $private, $handler]) {
            $regex = '#^' . str_replace('{id}', '(\d{1,18})', $pattern) . '$#D';
            if (preg_match($regex, $request->path, $match) !== 1) {
                continue;
            }
            $pathExists = true;
            if ($verb !== $method) {
                continue;
            }
            if ($verb === 'POST' && !$this->session->csrfMatches($request->post('_csrf'))) {
                throw new HttpException(403, 'Esta página ficou aberta por muito tempo. Volte, recarregue e tente de novo.');
            }
            if ($private && $this->user === null) {
                return Response::redirect('/entrar');
            }

            return $handler($request, (int) ($match[1] ?? 0));
        }

        throw $pathExists
            ? new HttpException(405, 'Esta ação não é permitida aqui.')
            : new HttpException(404, 'Esta página não existe ou mudou de endereço.');
    }

    /** @param array<string, mixed> $data */
    public function view(string $template, string $title, array $data = [], int $status = 200): Response
    {
        $data += ['errors' => [], 'old' => []];

        return new Response(View::render($template, $data + [
            'title' => $title,
            'user' => $this->user,
            'demo' => $this->config->demo,
            'csrf' => $this->session->csrfToken(),
            'flash' => $this->session->takeFlash(),
        ]), $status);
    }

    private function health(): Response
    {
        $this->pdo->query('SELECT 1');

        return new Response('ok', 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function error(int $status, string $message): Response
    {
        return $this->view('erro', 'Erro', ['status' => $status, 'message' => $message], $status);
    }
}
