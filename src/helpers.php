<?php

declare(strict_types=1);

/** Escapa texto para HTML. Toda saída de dados nas views passa por aqui. */
function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Endereço do arquivo com a versão do conteúdo: depois de um deploy, ninguém vê a página nova com o estilo antigo em cache. */
function asset(string $file): string
{
    return "/assets/$file?v=" . substr((string) md5_file(dirname(__DIR__) . "/public/assets/$file"), 0, 8);
}

/** "Em 12 min" quando falta menos de uma hora; senão, o dia. */
function quando(DateTimeImmutable $date): string
{
    $minutes = (int) ceil(($date->getTimestamp() - time()) / 60);

    return $minutes > 0 && $minutes < 60 ? "Em $minutes min" : dia($date);
}

/** "Hoje", "Amanhã" ou "sex., 26 de dez." */
function dia(DateTimeImmutable $date, ?DateTimeImmutable $now = null): string
{
    $now ??= new DateTimeImmutable();
    if ($date->format('Y-m-d') === $now->format('Y-m-d')) {
        return 'Hoje';
    }
    if ($date->format('Y-m-d') === $now->modify('+1 day')->format('Y-m-d')) {
        return 'Amanhã';
    }
    $week = ['dom.', 'seg.', 'ter.', 'qua.', 'qui.', 'sex.', 'sáb.'];
    $months = ['jan.', 'fev.', 'mar.', 'abr.', 'mai.', 'jun.', 'jul.', 'ago.', 'set.', 'out.', 'nov.', 'dez.'];

    return $week[(int) $date->format('w')] . ', ' . $date->format('j') . ' de ' . $months[(int) $date->format('n') - 1];
}

/** @return array<string, string> datas em que dá para marcar carona, de hoje até o prazo máximo */
function proximosDias(): array
{
    $today = new DateTimeImmutable('today');
    $days = [];
    for ($i = 0; $i <= IFCar\Domain\Validator::MAX_DAYS; $i++) {
        $day = $today->modify("+$i days");
        $days[$day->format('Y-m-d')] = dia($day);
    }

    return $days;
}

function vagas(int $n): string
{
    return match (true) {
        $n <= 0 => 'Lotada',
        $n === 1 => '1 vaga',
        default => "$n vagas",
    };
}

function telefone(string $digits): string
{
    return preg_replace('/^(\d{2})(\d{4,5})(\d{4})$/', '($1) $2-$3', $digits) ?? $digits;
}
