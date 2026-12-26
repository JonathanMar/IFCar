<?php

declare(strict_types=1);

namespace IFCar\Mail;

use IFCar\Domain\Ride;
use IFCar\Domain\User;

/** Textos dos e-mails. Uma falha de envio vai para o log e não desfaz o que a pessoa acabou de fazer. */
final readonly class Notices
{
    public function __construct(private Mailer $mailer, private string $appUrl)
    {
    }

    public function confirmEmail(User $user, string $token): bool
    {
        return $this->send($user->email, 'Confirme seu e-mail no IFCar', <<<TEXT
            Olá, $user->name.

            Abra o link para confirmar seu e-mail e poder reservar e oferecer caronas:
            $this->appUrl/confirmar-email/link?token=$token

            Ele vale por 24 horas. Se você não criou uma conta no IFCar, ignore esta mensagem.
            TEXT);
    }

    public function resetPassword(User $user, string $token): bool
    {
        return $this->send($user->email, 'Crie uma nova senha no IFCar', <<<TEXT
            Olá, $user->name.

            Abra o link para criar uma nova senha:
            $this->appUrl/redefinir-senha?token=$token

            Ele vale por 1 hora e só funciona uma vez. Se não foi você que pediu, ignore esta mensagem: sua senha continua a mesma.
            TEXT);
    }

    public function passwordChanged(User $user): bool
    {
        return $this->send($user->email, 'Sua senha do IFCar foi alterada', <<<TEXT
            Olá, $user->name.

            A senha da sua conta acabou de ser alterada, e os outros aparelhos foram desconectados.

            Se não foi você, crie uma nova senha agora:
            $this->appUrl/esqueci-a-senha
            TEXT);
    }

    public function booked(User $driver, User $passenger, Ride $ride): bool
    {
        return $this->send($driver->email, "$passenger->name reservou vaga na sua carona", <<<TEXT
            $passenger->name vai com você.

            {$this->summary($ride)}

            Veja o contato e combine o encontro:
            {$this->link($ride)}
            TEXT);
    }

    public function unbooked(User $driver, User $passenger, Ride $ride): bool
    {
        return $this->send($driver->email, "$passenger->name desistiu da vaga", <<<TEXT
            $passenger->name cancelou a reserva, e a vaga voltou para a lista.

            {$this->summary($ride)}
            {$this->link($ride)}
            TEXT);
    }

    public function rideCancelled(User $passenger, Ride $ride): bool
    {
        return $this->send($passenger->email, 'Sua carona foi cancelada', <<<TEXT
            A carona de $ride->driverName foi cancelada.

            {$this->summary($ride)}

            Procure outra saída:
            $this->appUrl/caronas
            TEXT);
    }

    /** O relato fica só no painel: o e-mail não leva dados das pessoas envolvidas. */
    public function reported(string $admin): bool
    {
        return $this->send($admin, 'Nova denúncia no IFCar', "Há uma denúncia para analisar:\n$this->appUrl/admin");
    }

    private function summary(Ride $ride): string
    {
        return "$ride->origin até $ride->destination, " . mb_strtolower(dia($ride->departsAt)) . ' (' . $ride->departsAt->format('d/m') . ') às '
            . $ride->departsAt->format('H:i') . '.';
    }

    private function link(Ride $ride): string
    {
        return "$this->appUrl/caronas/$ride->id";
    }

    private function send(string $to, string $subject, string $text): bool
    {
        try {
            $this->mailer->send($to, $subject, $text . "\n\nIFCar\n$this->appUrl");

            return true;
        } catch (\Throwable $e) {
            error_log('Falha ao enviar e-mail: ' . $e::class . ': ' . $e->getMessage());

            return false;
        }
    }
}
