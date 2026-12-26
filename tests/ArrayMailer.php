<?php

declare(strict_types=1);

namespace IFCar\Tests;

use IFCar\Mail\Mailer;
use RuntimeException;

final class ArrayMailer implements Mailer
{
    /** @var list<array{to: string, subject: string, text: string}> */
    public array $sent = [];
    public bool $fails = false;

    public function send(string $to, string $subject, string $text): void
    {
        if ($this->fails) {
            throw new RuntimeException('Servidor de e-mail fora do ar.');
        }
        $this->sent[] = compact('to', 'subject', 'text');
    }
}
