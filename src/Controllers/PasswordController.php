<?php

declare(strict_types=1);

namespace IFCar\Controllers;

use IFCar\Domain\Tokens;
use IFCar\Domain\Users;
use IFCar\Domain\Validator;
use IFCar\Http\RateLimiter;
use IFCar\Http\Request;
use IFCar\Http\Response;

/** Recuperação de senha e confirmação de e-mail: tudo que depende de um link enviado por mensagem. */
final readonly class PasswordController extends Controller
{
    public function forgotForm(): Response
    {
        return $this->app->view('esqueci-a-senha', 'Recuperar senha');
    }

    public function forgot(Request $request): Response
    {
        $v = new Validator();
        $email = $v->email($request->post('email'), []);
        if ($v->errors !== []) {
            return $this->app->view('esqueci-a-senha', 'Recuperar senha', ['old' => ['email' => $email], 'errors' => $v->errors], 422);
        }
        $limiter = new RateLimiter($this->app->pdo);
        $limiter->hit("forgot-ip:$request->ip", 100);
        $limiter->hit("forgot:$email", 3);

        $user = (new Users($this->app->pdo))->findByEmail($email);
        if ($user !== null && !$user->suspended) {
            $this->app->notices->resetPassword($user, (new Tokens($this->app->pdo))->issue($user->id, Tokens::RESET));
        }

        // A mesma resposta com ou sem conta.
        return $this->app->view('verifique-seu-email', 'Verifique seu e-mail', ['email' => $email]);
    }

    public function resetForm(Request $request): Response
    {
        return $this->resetView($request->query('token'));
    }

    public function reset(Request $request): Response
    {
        $token = $request->post('token');
        $password = $request->rawPost('password');
        $v = new Validator();
        $v->password($password);
        if ($v->errors !== []) {
            return $this->resetView($token, $v->errors);
        }
        $id = (new Tokens($this->app->pdo))->consume($token, Tokens::RESET);
        $users = new Users($this->app->pdo);
        $user = $id === null ? null : $users->find($id);
        if ($user === null) {
            return $this->resetView('');
        }
        $users->setPassword($user->id, $password);
        // Quem abriu o link recebeu a mensagem, então o e-mail está confirmado.
        $users->verify($user->id);
        (new RateLimiter($this->app->pdo))->clear("login:$request->ip:$user->email");
        $this->app->notices->passwordChanged($user);
        $this->app->session->logout();
        $this->app->session->flash('Senha alterada. Entre com a nova.');

        return Response::redirect('/entrar');
    }

    public function pending(): Response
    {
        return $this->user()->verified
            ? Response::redirect('/caronas')
            : $this->app->view('confirmar-email', 'Confirme seu e-mail', ['old' => ['email' => $this->user()->email]]);
    }

    /** Reenvia o link e, se for o caso, corrige o e-mail digitado errado no cadastro. */
    public function resend(Request $request): Response
    {
        $user = $this->user();
        if ($user->verified) {
            return Response::redirect('/caronas');
        }
        $v = new Validator();
        $email = $v->email($request->post('email'), $this->app->config->emailDomains);
        if ($v->errors !== []) {
            return $this->app->view('confirmar-email', 'Confirme seu e-mail', ['old' => ['email' => $email], 'errors' => $v->errors], 422);
        }
        (new RateLimiter($this->app->pdo))->hit("confirm:$user->id", 5);
        $users = new Users($this->app->pdo);
        if ($email !== $user->email) {
            $users->correctEmail($user->id, $email);
        }
        $this->sendConfirmation($user->id);

        return Response::redirect('/confirmar-email');
    }

    public function sendConfirmation(int $userId): void
    {
        $user = (new Users($this->app->pdo))->find($userId);
        if ($user === null || $user->verified) {
            return;
        }
        $sent = $this->app->notices->confirmEmail($user, (new Tokens($this->app->pdo))->issue($user->id, Tokens::CONFIRM));
        $sent
            ? $this->app->session->flash("Enviamos o link para $user->email.")
            : $this->app->session->flash('Não conseguimos enviar o e-mail agora. Tente de novo em alguns minutos.', 'erro');
    }

    /** Abrir o link só mostra o botão: programas de e-mail visitam links sozinhos e gastariam a confirmação. */
    public function confirmForm(Request $request): Response
    {
        $token = $request->query('token');
        $valid = (new Tokens($this->app->pdo))->isValid($token, Tokens::CONFIRM);

        return $this->app->view('confirmar-link', 'Confirmar e-mail', ['token' => $valid ? $token : ''], $valid ? 200 : 410);
    }

    public function confirm(Request $request): Response
    {
        $id = (new Tokens($this->app->pdo))->consume($request->post('token'), Tokens::CONFIRM);
        if ($id === null) {
            return $this->app->view('confirmar-link', 'Confirmar e-mail', ['token' => ''], 410);
        }
        (new Users($this->app->pdo))->verify($id);
        $this->app->session->flash('E-mail confirmado. Você já pode reservar e oferecer caronas.');

        return Response::redirect($this->app->user === null ? '/entrar' : '/caronas');
    }

    /** @param array<string, string> $errors */
    private function resetView(string $token, array $errors = []): Response
    {
        $valid = (new Tokens($this->app->pdo))->isValid($token, Tokens::RESET);

        return $this->app->view('redefinir-senha', 'Criar nova senha', [
            'token' => $valid ? $token : '', 'errors' => $errors,
        ], !$valid ? 410 : ($errors === [] ? 200 : 422));
    }
}
