<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Biblioteca\App;
use Biblioteca\Config;
use Biblioteca\Response;

Config::load(dirname(__DIR__) . '/.env');
Response::cors(Config::corsOrigins());

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    Response::empty(204);
}

\Flight::map('error', function (Throwable $exception): void {
    $debug = Config::bool('APP_DEBUG', false);

    Response::error(
        'Error interno del servidor',
        500,
        $debug ? [
            'exception' => $exception::class,
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
        ] : null
    );
});

\Flight::map('notFound', function (): void {
    Response::error('Ruta no encontrada', 404);
});

\Flight::map('methodNotFound', function (): void {
    Response::error('Método no permitido', 405);
});

(new App())->registerRoutes();

\Flight::start();
