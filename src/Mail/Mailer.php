<?php

declare(strict_types=1);

namespace IFCar\Mail;

interface Mailer
{
    /** Lança exceção quando a mensagem não pôde ser entregue ao servidor. */
    public function send(string $to, string $subject, string $text): void;
}
