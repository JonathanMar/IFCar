<?php

declare(strict_types=1);

namespace IFCar\Mail;

use IFCar\Config;
use PHPMailer\PHPMailer\PHPMailer;

final class SmtpMailer implements Mailer
{
    private ?PHPMailer $smtp = null;

    public function __construct(private readonly Config $config)
    {
    }

    public function send(string $to, string $subject, string $text): void
    {
        // A mesma conexão serve para avisar vários passageiros.
        $mail = $this->smtp ??= $this->connect();
        $mail->clearAddresses();
        $mail->addAddress($to);
        $mail->Subject = $subject;
        $mail->Body = $text;
        $mail->send();
    }

    private function connect(): PHPMailer
    {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $this->config->smtpHost;
        $mail->Port = $this->config->smtpPort;
        $mail->SMTPSecure = match ($this->config->smtpPort) {
            465 => PHPMailer::ENCRYPTION_SMTPS,
            587 => PHPMailer::ENCRYPTION_STARTTLS,
            default => '',
        };
        $mail->SMTPAuth = $this->config->smtpUser !== '';
        $mail->Username = $this->config->smtpUser;
        $mail->Password = $this->config->smtpPassword;
        $mail->SMTPKeepAlive = true;
        $mail->Timeout = 10;
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->XMailer = null;
        $mail->setFrom($this->config->mailFrom, 'IFCar');

        return $mail;
    }
}
