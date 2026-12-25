<?php

declare(strict_types=1);

namespace IFCar\Controllers;

use IFCar\Domain\DemoData;
use IFCar\Domain\DomainException;
use IFCar\Domain\Users;
use IFCar\Domain\Validator;
use IFCar\Http\HttpException;
use IFCar\Http\RateLimiter;
use IFCar\Http\Request;
use IFCar\Http\Response;

final readonly class AuthController extends Controller
{
    public function loginForm(): Response
    {
        return $this->app->user !== null ? Response::redirect('/caronas') : $this->app->view('entrar', 'Entrar');
    }

    public function login(Request $request): Response
    {
        $email = mb_strtolower($request->post('email'));
        $limiter = new RateLimiter($this->app->pdo);
        $limiter->hit("login-ip:$request->ip", 50);
        $limiter->hit("login:$request->ip:$email", 8);

        $user = (new Users($this->app->pdo))->authenticate($email, $request->rawPost('password'));
        if ($user === null) {
            return $this->app->view('entrar', 'Entrar', [
                'old' => ['email' => $email],
                'errors' => ['form' => 'E-mail ou senha incorretos.'],
            ], 422);
        }
        $limiter->clear("login:$request->ip:$email");
        $this->app->session->login($user->id);

        return Response::redirect('/caronas');
    }

    public function visitor(Request $request): Response
    {
        if (!$this->app->config->demo) {
            throw new HttpException(404, 'Esta página não existe ou mudou de endereço.');
        }
        (new RateLimiter($this->app->pdo))->hit("visitor:$request->ip", 20);
        $this->app->session->login((new DemoData($this->app->pdo))->createVisitor());
        $this->app->session->flash('Você entrou como visitante. Reserve uma vaga ou ofereça uma carona.');

        return Response::redirect('/caronas');
    }

    public function registerForm(): Response
    {
        return $this->app->user !== null ? Response::redirect('/caronas') : $this->registerView();
    }

    public function register(Request $request): Response
    {
        $v = new Validator();
        $name = $v->text('name', $request->post('name'), 3, 80, 'seu nome');
        $email = $v->email($request->post('email'), $this->app->config->emailDomains);
        $phone = $v->phone($request->post('phone'));
        $password = $request->rawPost('password');
        $v->password($password);
        $old = ['name' => $name, 'email' => $email, 'phone' => $request->post('phone')];

        if ($v->errors !== []) {
            return $this->registerView($old, $v->errors);
        }
        (new RateLimiter($this->app->pdo))->hit("register:$request->ip", 10);
        try {
            $id = (new Users($this->app->pdo))->create($name, $email, $password, $phone);
        } catch (DomainException $e) {
            return $this->registerView($old, ['email' => $e->getMessage()]);
        }
        $this->app->session->login($id);
        $this->app->session->flash('Conta criada. Veja as próximas caronas ou ofereça a sua.');

        return Response::redirect('/caronas');
    }

    public function logout(): Response
    {
        $this->app->session->logout();

        return Response::redirect('/');
    }

    /**
     * @param array<string, string> $old
     * @param array<string, string> $errors
     */
    private function registerView(array $old = [], array $errors = []): Response
    {
        return $this->app->view('cadastro', 'Criar conta', [
            'old' => $old, 'errors' => $errors, 'domains' => $this->app->config->emailDomains,
        ], $errors === [] ? 200 : 422);
    }
}
