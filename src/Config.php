<?php

declare(strict_types=1);

namespace IFCar;

final readonly class Config
{
    /** @param list<string> $emailDomains */
    public function __construct(
        public ?string $databaseUrl = null,
        public string $sqlitePath = ':memory:',
        public array $emailDomains = [],
        public bool $demo = false,
        public bool $trustProxy = false,
    ) {
    }

    public static function fromEnv(string $root): self
    {
        self::loadDotEnv($root . '/.env');
        $domains = array_map(
            static fn (string $d): string => strtolower(ltrim(trim($d), '@')),
            explode(',', self::env('ALLOWED_EMAIL_DOMAINS')),
        );

        return new self(
            databaseUrl: self::env('DATABASE_URL') ?: null,
            sqlitePath: self::env('SQLITE_PATH') ?: $root . '/var/ifcar.sqlite',
            emailDomains: array_values(array_filter($domains, static fn (string $d): bool => $d !== '')),
            demo: self::env('APP_DEMO') === '1',
            trustProxy: self::env('TRUST_PROXY') === '1',
        );
    }

    private static function env(string $key): string
    {
        $value = getenv($key);

        return $value === false ? '' : trim($value);
    }

    /** Variáveis já definidas no ambiente têm prioridade sobre o arquivo. */
    private static function loadDotEnv(string $file): void
    {
        if (!is_file($file)) {
            return;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            if (preg_match('/^\s*([A-Z_]+)\s*=\s*(.*?)\s*$/', $line, $m) && getenv($m[1]) === false) {
                putenv($m[1] . '=' . trim($m[2], '"\''));
            }
        }
    }
}
