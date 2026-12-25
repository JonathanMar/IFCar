<?php

declare(strict_types=1);

namespace IFCar\Http;

final readonly class Request
{
    /**
     * @param array<mixed> $query
     * @param array<mixed> $post
     */
    public function __construct(
        public string $method,
        public string $path,
        private array $query = [],
        private array $post = [],
        public string $ip = '127.0.0.1',
        public bool $https = false,
    ) {
    }

    public static function fromGlobals(bool $trustProxy): self
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $path = is_string($path) ? '/' . trim(rawurldecode($path), '/') : '/';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $https = ($_SERVER['HTTPS'] ?? 'off') !== 'off';

        if ($trustProxy) {
            $ip = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $ip)[0]);
            $https = $https || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        }

        return new self($_SERVER['REQUEST_METHOD'] ?? 'GET', $path, $_GET, $_POST, $ip, $https);
    }

    public function query(string $key): string
    {
        return self::text($this->query[$key] ?? '');
    }

    public function post(string $key): string
    {
        return self::text($this->post[$key] ?? '');
    }

    /** Senhas não passam por trim: espaços fazem parte delas. */
    public function rawPost(string $key): string
    {
        $value = $this->post[$key] ?? '';

        return is_string($value) ? $value : '';
    }

    private static function text(mixed $value): string
    {
        return is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim(str_replace("\0", '', $value)) : '';
    }
}
