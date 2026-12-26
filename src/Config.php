<?php

declare(strict_types=1);

namespace IFCar;

final readonly class Config
{
    /**
     * @param list<string> $emailDomains
     * @param list<string> $adminEmails
     */
    public function __construct(
        public ?string $databaseUrl = null,
        public string $sqlitePath = ':memory:',
        public array $emailDomains = [],
        public bool $demo = false,
        public bool $trustProxy = false,
        public string $appUrl = 'http://localhost:8000',
        public array $adminEmails = [],
        public string $smtpHost = '',
        public int $smtpPort = 587,
        public string $smtpUser = '',
        public string $smtpPassword = '',
        public string $mailFrom = '',
    ) {
    }

    public static function fromEnv(string $root): self
    {
        self::loadDotEnv($root . '/.env');
        $demo = self::env('APP_DEMO') === '1';

        return new self(
            // A demonstração nunca toca no banco real, mesmo que ele esteja configurado.
            databaseUrl: $demo ? null : (self::env('DATABASE_URL') ?: null),
            sqlitePath: self::env('SQLITE_PATH') ?: $root . '/var/ifcar.sqlite',
            emailDomains: array_map(static fn (string $d): string => ltrim($d, '@'), self::items('ALLOWED_EMAIL_DOMAINS')),
            demo: $demo,
            trustProxy: self::env('TRUST_PROXY') === '1',
            appUrl: rtrim(self::env('APP_URL') ?: 'http://localhost:8000', '/'),
            adminEmails: self::items('ADMIN_EMAILS'),
            smtpHost: self::env('SMTP_HOST'),
            smtpPort: (int) (self::env('SMTP_PORT') ?: 587),
            smtpUser: self::env('SMTP_USER'),
            smtpPassword: self::env('SMTP_PASSWORD'),
            mailFrom: self::env('MAIL_FROM'),
        );
    }

    /** @return list<string> itens separados por vírgula, em minúsculas */
    private static function items(string $key): array
    {
        $items = array_map(static fn (string $v): string => strtolower(trim($v)), explode(',', self::env($key)));

        return array_values(array_filter($items, static fn (string $v): bool => $v !== ''));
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
