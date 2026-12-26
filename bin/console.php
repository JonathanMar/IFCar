<?php

declare(strict_types=1);

use IFCar\Config;
use IFCar\Database;
use IFCar\Domain\DemoData;
use IFCar\Domain\Retention;

require dirname(__DIR__) . '/vendor/autoload.php';
date_default_timezone_set('America/Sao_Paulo');

$pdo = Database::connect(Config::fromEnv(dirname(__DIR__)));

switch ($argv[1] ?? '') {
    case 'migrate':
        Database::migrate($pdo);
        (new Retention($pdo))->run();
        echo "Banco pronto.\n";
        break;
    case 'seed':
        Database::migrate($pdo);
        (new DemoData($pdo))->refill();
        echo "Caronas fictícias criadas.\n";
        break;
    default:
        fwrite(STDERR, "Uso: php bin/console.php migrate|seed\n");
        exit(1);
}
