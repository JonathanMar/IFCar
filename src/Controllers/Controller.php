<?php

declare(strict_types=1);

namespace IFCar\Controllers;

use IFCar\App;
use IFCar\Domain\User;
use LogicException;

abstract readonly class Controller
{
    public function __construct(protected App $app)
    {
    }

    /** Só é chamado em rotas privadas, em que a pessoa já está autenticada. */
    protected function user(): User
    {
        return $this->app->user ?? throw new LogicException('Rota privada sem usuário.');
    }
}
