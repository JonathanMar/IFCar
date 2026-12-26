<?php

declare(strict_types=1);

use IFCar\App;
use IFCar\Config;
use IFCar\Database;
use IFCar\Http\DatabaseSessionHandler;
use IFCar\Http\Request;
use IFCar\Http\Session;
use IFCar\Mail\FileMailer;
use IFCar\Mail\NullMailer;
use IFCar\Mail\SmtpMailer;

// No servidor embutido do PHP, deixa os arquivos estáticos serem servidos diretamente.
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

require dirname(__DIR__) . '/vendor/autoload.php';

ini_set('display_errors', '0');
ini_set('log_errors', '1');
date_default_timezone_set('America/Sao_Paulo');

try {
    $config = Config::fromEnv(dirname(__DIR__));
    $request = Request::fromGlobals($config->trustProxy);
    $pdo = Database::connect($config);

    session_set_save_handler(new DatabaseSessionHandler($pdo), true);
    session_name('ifcar');
    session_start([
        'use_strict_mode' => true,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => $request->https,
        'cookie_lifetime' => DatabaseSessionHandler::TTL,
        'gc_maxlifetime' => DatabaseSessionHandler::TTL,
    ]);

    $mailer = match (true) {
        $config->demo => new NullMailer(),
        $config->smtpHost !== '' => new SmtpMailer($config),
        default => new FileMailer(dirname(__DIR__) . '/var/emails'),
    };
    $response = (new App($pdo, $config, new Session($_SESSION, native: true), $mailer))->handle($request);
    session_write_close();
    $response->send($request->https);
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'O IFCar está fora do ar no momento. Tente de novo em alguns minutos.';
}
