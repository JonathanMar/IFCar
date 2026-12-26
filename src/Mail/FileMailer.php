<?php

declare(strict_types=1);

namespace IFCar\Mail;

/** Em desenvolvimento, grava as mensagens em uma pasta em vez de enviar. */
final readonly class FileMailer implements Mailer
{
    public function __construct(private string $dir)
    {
    }

    public function send(string $to, string $subject, string $text): void
    {
        if (!is_dir($this->dir)) {
            mkdir($this->dir, 0770, true);
        }
        $file = $this->dir . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.txt';
        file_put_contents($file, "Para: $to\nAssunto: $subject\n\n$text\n");
    }
}
