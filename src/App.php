<?php

declare(strict_types=1);

namespace Biblioteca;

use PDO;
use PDOException;

final class App
{
    /**
     * @var array<string,array<string,mixed>>
     */
    private array $resources;

    public function __construct()
    {
        $this->resources = require __DIR__ . '/resources.php';
    }

    public function registerRoutes(): void
    {
        \Flight::route('GET /', fn () => $this->root());
        \Flight::route('GET /api', fn () => $this->apiIndex());
        \Flight::route('GET /api/health', fn () => $this->health());

        foreach (array_keys($this->resources) as $resource) {
            \Flight::route('GET /api/' . $resource, fn () => $this->listResource($resource));
            \Flight::route('GET /api/' . $resource . '/@id', fn (string $id) => $this->findResource($resource, (int) $id));
            \Flight::route('POST /api/' . $resource, fn () => $this->createResource($resource));
            \Flight::route('PUT /api/' . $resource . '/@id', fn (string $id) => $this->updateResource($resource, (int) $id));
            \Flight::route('PATCH /api/' . $resource . '/@id', fn (string $id) => $this->updateResource($resource, (int) $id));
            \Flight::route('DELETE /api/' . $resource . '/@id', fn (string $id) => $this->deleteResource($resource, (int) $id));
        }

        \Flight::route('GET /api/prestamos', fn () => $this->listLoans());
        \Flight::route('GET /api/prestamos/@id', fn (string $id) => $this->findLoan((int) $id));
        \Flight::route('POST /api/prestamos', fn () => $this->createLoan());
        \Flight::route('POST /api/prestamos/@id/devolver', fn (string $id) => $this->returnLoan((int) $id));

        \Flight::route('GET /api/devoluciones', fn () => $this->listReturns());
        \Flight::route('POST /api/devoluciones', fn () => $this->createReturn());

        \Flight::route('GET /api/historial', fn () => $this->history());
        \Flight::route('GET /api/libros-disponibles', fn () => $this->availableBooks());
        \Flight::route('GET /api/reportes/resumen', fn () => $this->summaryReport());
        \Flight::route('GET /api/reportes/prestamos', fn () => $this->loansReport());
    }

    private function root(): never
    {
        Response::json([
            'ok' => true,
            'name' => 'BibliotecaBack',
            'message' => 'API REST de biblioteca universitaria con Flight PHP',
            'entrypoint' => '/api',
        ]);
    }

    private function apiIndex(): never
    {
        Response::json([
            'ok' => true,
            'name' => 'BibliotecaBack',
            'framework' => 'Flight PHP',
            'version' => '1.0.0',
            'database' => Config::database()['database'],
            'endpoints' => [
                '/api/health',
                '/api/libros',
                '/api/autores',
                '/api/categorias',
                '/api/estudiantes',
                '/api/usuarios',
                '/api/prestamos',
                '/api/devoluciones',
                '/api/historial',
                '/api/libros-disponibles',
                '/api/reportes/resumen',
                '/api/reportes/prestamos',
            ],
        ]);
    }

    private function health(): never
    {
        $database = [
            'connected' => false,
            'name' => Config::database()['database'],
        ];

        try {
            Database::connection()->query('SELECT 1');
            $database['connected'] = true;
        } catch (PDOException $exception) {
            $database['error'] = $exception->getMessage();
        }

        Response::json([
            'ok' => true,
            'service' => 'BibliotecaBack',
            'framework' => 'Flight PHP',
            'php' => PHP_VERSION,
            'database' => $database,
        ]);
    }

    private function listResource(string $resource): never
    {
        Response::json(['ok' => true] + $this->repository($resource)->list($_GET));
    }

    private function findResource(string $resource, int $id): never
    {
        $row = $this->repository($resource)->find($id);

        if ($row === null) {
            Response::error('Registro no encontrado', 404);
        }

        Response::json(['ok' => true, 'data' => $row]);
    }

    private function createResource(string $resource): never
    {
        Response::json([
            'ok' => true,
            'data' => $this->repository($resource)->create(Request::jsonBody()),
        ], 201);
    }

    private function updateResource(string $resource, int $id): never
    {
        Response::json([
            'ok' => true,
            'data' => $this->repository($resource)->update($id, Request::jsonBody()),
        ]);
    }

    private function deleteResource(string $resource, int $id): never
    {
        if (!$this->repository($resource)->delete($id)) {
            Response::error('Registro no encontrado', 404);
        }

        Response::json(['ok' => true, 'message' => 'Registro eliminado']);
    }

    private function listLoans(): never
    {
        Response::json(['ok' => true, 'data' => $this->loans()->list($_GET)]);
    }

    private function findLoan(int $id): never
    {
        Response::json(['ok' => true, 'data' => $this->loans()->find($id)]);
    }

    private function createLoan(): never
    {
        Response::json(['ok' => true, 'data' => $this->loans()->create(Request::jsonBody())], 201);
    }

    private function returnLoan(int $id): never
    {
        Response::json(['ok' => true, 'data' => $this->loans()->returnBook($id, Request::jsonBody())]);
    }

    private function listReturns(): never
    {
        Response::json(['ok' => true, 'data' => $this->loans()->returns($_GET)]);
    }

    private function createReturn(): never
    {
        $body = Request::jsonBody();
        $loanId = (int) ($body['prestamo_id'] ?? 0);

        if ($loanId <= 0) {
            Response::error('El campo "prestamo_id" es obligatorio', 422);
        }

        Response::json(['ok' => true, 'data' => $this->loans()->returnBook($loanId, $body)]);
    }

    private function history(): never
    {
        Response::json(['ok' => true, 'data' => $this->loans()->list($_GET)]);
    }

    private function availableBooks(): never
    {
        $query = $_GET;
        $query['disponibles'] = '1';

        Response::json(['ok' => true] + $this->repository('libros')->list($query));
    }

    private function summaryReport(): never
    {
        Response::json(['ok' => true, 'data' => $this->reports()->summary()]);
    }

    private function loansReport(): never
    {
        Response::json(['ok' => true, 'data' => $this->reports()->loans()]);
    }

    private function repository(string $resource): CrudRepository
    {
        if (!isset($this->resources[$resource])) {
            Response::error('Recurso no encontrado', 404);
        }

        return new CrudRepository($this->pdo(), $this->resources[$resource]);
    }

    private function loans(): LoanController
    {
        return new LoanController($this->pdo());
    }

    private function reports(): ReportController
    {
        return new ReportController($this->pdo());
    }

    private function pdo(): PDO
    {
        return Database::connection();
    }
}
