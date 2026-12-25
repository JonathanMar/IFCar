<?php

declare(strict_types=1);

namespace IFCar\Domain;

use DateTimeImmutable;

/** Junta os erros por campo para o formulário mostrar todos de uma vez. */
final class Validator
{
    /** @var array<string, string> */
    public array $errors = [];

    public function text(string $field, string $value, int $min, int $max, string $label): string
    {
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';
        $length = mb_strlen($value);
        if ($length < $min) {
            $this->errors[$field] = $length === 0 ? "Preencha $label." : "Use pelo menos $min caracteres em $label.";
        } elseif ($length > $max) {
            $this->errors[$field] = "Use no máximo $max caracteres em $label.";
        }

        return $value;
    }

    /** @param list<string> $domains */
    public function email(string $value, array $domains): string
    {
        $value = mb_strtolower($value);
        if (strlen($value) > 254 || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->errors['email'] = 'Informe um e-mail válido, como nome@exemplo.com.';
        } elseif ($domains !== [] && !in_array(substr((string) strrchr($value, '@'), 1), $domains, true)) {
            $this->errors['email'] = 'Use seu e-mail institucional: @' . implode(' ou @', $domains) . '.';
        }

        return $value;
    }

    public function password(string $value): void
    {
        // 72 bytes é o limite do bcrypt: o que passa disso seria ignorado em silêncio.
        if (mb_strlen($value) < 8) {
            $this->errors['password'] = 'Use pelo menos 8 caracteres na senha.';
        } elseif (strlen($value) > 72) {
            $this->errors['password'] = 'Use uma senha mais curta, de até 72 caracteres.';
        }
    }

    public function phone(string $value): ?string
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';
        if ($value !== '' && preg_match('/^[1-9]\d{9,10}$/', $digits) !== 1) {
            $this->errors['phone'] = 'Informe o telefone com DDD, como (35) 99999-0000.';
        }

        return $digits === '' ? null : $digits;
    }

    public function departure(string $date, string $time): ?DateTimeImmutable
    {
        $value = DateTimeImmutable::createFromFormat('!Y-m-d H:i', "$date $time");
        if ($value === false || $value->format('Y-m-d H:i') !== "$date $time") {
            $this->errors['date'] = 'Informe o dia e o horário da saída.';

            return null;
        }
        $now = new DateTimeImmutable();
        if ($value <= $now) {
            $this->errors['date'] = 'Escolha um horário que ainda não passou.';
        } elseif ($value > $now->modify('+60 days')) {
            $this->errors['date'] = 'Escolha uma data nos próximos 60 dias.';
        }

        return $value;
    }

    public function seats(string $value): int
    {
        if (preg_match('/^[1-6]$/', $value) !== 1) {
            $this->errors['seats'] = 'Ofereça de 1 a 6 vagas.';
        }

        return (int) $value;
    }
}
