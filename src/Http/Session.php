<?php

declare(strict_types=1);

namespace IFCar\Http;

/** Envolve $_SESSION para que os testes usem um array comum. */
final class Session
{
    /** @var array<mixed> */
    private array $data;

    /** @param array<mixed> $data */
    public function __construct(array &$data, private readonly bool $native = false)
    {
        $this->data = &$data;
    }

    public function userId(): ?int
    {
        $id = $this->data['user_id'] ?? null;

        return is_int($id) ? $id : null;
    }

    /** Troca o ID no login para impedir fixação de sessão. */
    public function login(int $userId): void
    {
        $this->reset();
        $this->data['user_id'] = $userId;
    }

    public function logout(): void
    {
        $this->reset();
    }

    public function csrfToken(): string
    {
        $token = $this->data['csrf'] ?? null;
        if (!is_string($token)) {
            $token = $this->data['csrf'] = bin2hex(random_bytes(32));
        }

        return $token;
    }

    public function csrfMatches(string $token): bool
    {
        $expected = $this->data['csrf'] ?? null;

        return is_string($expected) && hash_equals($expected, $token);
    }

    public function flash(string $message, string $type = 'ok'): void
    {
        $this->data['flash'] = ['message' => $message, 'type' => $type];
    }

    /** @return array{message: string, type: string}|null */
    public function takeFlash(): ?array
    {
        /** @var array{message: string, type: string}|null $flash */
        $flash = $this->data['flash'] ?? null;
        unset($this->data['flash']);

        return $flash;
    }

    private function reset(): void
    {
        foreach (array_keys($this->data) as $key) {
            unset($this->data[$key]);
        }
        if ($this->native) {
            session_regenerate_id(true);
        }
    }
}
