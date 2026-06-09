<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Config.php';
require_once dirname(__DIR__) . '/src/Database.php';

use Biblioteca\Config;
use Biblioteca\Database;

Config::load(dirname(__DIR__) . '/.env');

$withSeed = in_array('--seed', $argv, true);
$files = [dirname(__DIR__) . '/database/schema.sql'];

if ($withSeed) {
    $files[] = dirname(__DIR__) . '/database/seed.sql';
}

try {
    $pdo = Database::connection();

    foreach ($files as $file) {
        $sql = file_get_contents($file);
        if ($sql === false) {
            throw new RuntimeException('No se pudo leer ' . $file);
        }

        $pdo->exec($sql);
        echo 'Ejecutado: ' . basename($file) . PHP_EOL;
    }

    echo 'Migración terminada para la base "' . Config::database()['database'] . '".' . PHP_EOL;
} catch (Throwable $exception) {
    fwrite(STDERR, 'Error: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
