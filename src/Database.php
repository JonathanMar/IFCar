<?php

declare(strict_types=1);

namespace IFCar;

use PDO;
use RuntimeException;

final class Database
{
    public static function connect(Config $config): PDO
    {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];

        if ($config->databaseUrl === null) {
            if ($config->sqlitePath !== ':memory:' && !is_dir(dirname($config->sqlitePath))) {
                mkdir(dirname($config->sqlitePath), 0770, true);
            }
            $pdo = new PDO('sqlite:' . $config->sqlitePath, options: $options);
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA busy_timeout = 5000');

            return $pdo;
        }

        $url = parse_url($config->databaseUrl);
        if ($url === false || !isset($url['host'], $url['path'])) {
            throw new RuntimeException('DATABASE_URL inválida.');
        }
        parse_str($url['query'] ?? '', $query);
        $sslmode = is_string($query['sslmode'] ?? null) ? $query['sslmode'] : 'prefer';
        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s;sslmode=%s',
            $url['host'],
            $url['port'] ?? 5432,
            ltrim($url['path'], '/'),
            $sslmode,
        );

        return new PDO($dsn, rawurldecode($url['user'] ?? ''), rawurldecode($url['pass'] ?? ''), $options);
    }

    public static function migrate(PDO $pdo): void
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $sql = file_get_contents(dirname(__DIR__) . "/database/schema.$driver.sql");
        if ($sql === false) {
            throw new RuntimeException("Schema não encontrado para $driver.");
        }
        $pdo->exec($sql);

        // Bancos criados antes destas colunas existirem.
        $columns = $pdo->query('SELECT * FROM users LIMIT 0');
        $existing = [];
        for ($i = 0; $columns !== false && $i < $columns->columnCount(); $i++) {
            $existing[] = $columns->getColumnMeta($i)['name'] ?? '';
        }
        foreach (['verified_at', 'suspended_at'] as $column) {
            if (!in_array($column, $existing, true)) {
                $pdo->exec("ALTER TABLE users ADD COLUMN $column TIMESTAMP");
            }
        }
    }

    /**
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public static function transaction(PDO $pdo, callable $work): mixed
    {
        $pdo->beginTransaction();
        try {
            $result = $work();
            $pdo->commit();

            return $result;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
