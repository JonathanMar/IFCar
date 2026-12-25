<?php

declare(strict_types=1);

namespace IFCar\Controllers;

use IFCar\Domain\Users;
use IFCar\Domain\Validator;
use IFCar\Http\Request;
use IFCar\Http\Response;

final readonly class AccountController extends Controller
{
    public function form(): Response
    {
        $user = $this->user();

        return $this->app->view('perfil', 'Perfil', ['old' => [
            'name' => $user->name,
            'phone' => $user->phone === null ? '' : telefone($user->phone),
            'car' => (string) $user->car,
        ]]);
    }

    public function update(Request $request): Response
    {
        $v = new Validator();
        $name = $v->text('name', $request->post('name'), 3, 80, 'seu nome');
        $phone = $v->phone($request->post('phone'));
        $car = $v->text('car', $request->post('car'), 0, 60, 'o veículo');
        if ($v->errors !== []) {
            return $this->app->view('perfil', 'Perfil', [
                'old' => ['name' => $name, 'phone' => $request->post('phone'), 'car' => $car],
                'errors' => $v->errors,
            ], 422);
        }
        (new Users($this->app->pdo))->update($this->user()->id, $name, $phone, $car === '' ? null : $car);
        $this->app->session->flash('Alterações salvas.');

        return Response::redirect('/perfil');
    }

    public function delete(): Response
    {
        (new Users($this->app->pdo))->delete($this->user()->id);
        $this->app->session->logout();
        $this->app->session->flash('Conta excluída, junto com suas caronas e reservas.');

        return Response::redirect('/');
    }
}
