<?php

declare(strict_types=1);

namespace IFCar\Http;

final readonly class Response
{
    private const SECURITY_HEADERS = [
        'Content-Security-Policy' => "default-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'",
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'same-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        'Cache-Control' => 'no-store',
    ];

    /** @param array<string, string> $headers */
    public function __construct(public string $body = '', public int $status = 200, public array $headers = [])
    {
    }

    public static function redirect(string $to): self
    {
        return new self('', 303, ['Location' => $to]);
    }

    /** @return array<string, string> */
    public function allHeaders(bool $https = false): array
    {
        $headers = ['Content-Type' => 'text/html; charset=UTF-8', ...self::SECURITY_HEADERS, ...$this->headers];
        if ($https) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }

        return $headers;
    }

    public function send(bool $https): void
    {
        http_response_code($this->status);
        header_remove('X-Powered-By');
        foreach ($this->allHeaders($https) as $name => $value) {
            header("$name: $value");
        }
        echo $this->body;
    }
}
