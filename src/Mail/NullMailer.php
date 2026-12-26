<?php

declare(strict_types=1);

namespace IFCar\Mail;

/** Na demonstração, nenhuma mensagem sai. */
final class NullMailer implements Mailer
{
    public function send(string $to, string $subject, string $text): void
    {
    }
}
