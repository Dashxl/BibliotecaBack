<?php

declare(strict_types=1);

namespace Biblioteca;

use PDO;

final class LoanController
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array<string,mixed> $query
     * @return list<array<string,mixed>>
     */
    public function list(array $query = []): array
    {
        $where = [];
        $params = [];

        if (!empty($query['estado'])) {
            $where[] = "(
                CASE
                    WHEN p.fecha_devolucion IS NULL AND p.fecha_limite < CURRENT_DATE THEN 'vencido'
                    ELSE p.estado
                END
            ) = :estado";
            $params['estado'] = $query['estado'];
        }

        if (!empty($query['q'])) {
            $where[] = '(l.titulo ILIKE :q OR e.nombre ILIKE :q OR e.matricula ILIKE :q)';
            $params['q'] = '%' . $query['q'] . '%';
        }

        $sql = $this->baseSelect();

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY p.created_at DESC LIMIT :limit OFFSET :offset';

        $statement = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $statement->bindValue(':' . $key, $value);
        }

        $statement->bindValue(':limit', min(max((int) ($query['limit'] ?? 50), 1), 100), PDO::PARAM_INT);
        $statement->bindValue(':offset', max((int) ($query['offset'] ?? 0), 0), PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    /**
     * @return array<string,mixed>
     */
    public function find(int $id): array
    {
        $statement = $this->pdo->prepare($this->baseSelect() . ' WHERE p.id = :id');
        $statement->execute(['id' => $id]);
        $loan = $statement->fetch();

        if ($loan === false) {
            Response::error('Préstamo no encontrado', 404);
        }

        return $loan;
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function create(array $data): array
    {
        foreach (['libro_id', 'estudiante_id', 'fecha_limite'] as $field) {
            if (empty($data[$field])) {
                Response::error('El campo "' . $field . '" es obligatorio', 422);
            }
        }

        $this->pdo->beginTransaction();

        try {
            $book = $this->lockedBook((int) $data['libro_id']);
            if ($book['disponibles'] <= 0) {
                Response::error('El libro no tiene ejemplares disponibles', 409);
            }

            $this->ensureActiveStudent((int) $data['estudiante_id']);

            $statement = $this->pdo->prepare("
                INSERT INTO prestamos (
                    libro_id,
                    estudiante_id,
                    usuario_prestamo_id,
                    fecha_prestamo,
                    fecha_limite,
                    observaciones,
                    estado
                )
                VALUES (
                    :libro_id,
                    :estudiante_id,
                    :usuario_prestamo_id,
                    COALESCE(CAST(:fecha_prestamo AS date), CURRENT_DATE),
                    CAST(:fecha_limite AS date),
                    :observaciones,
                    'activo'
                )
                RETURNING id
            ");

            $statement->execute([
                'libro_id' => (int) $data['libro_id'],
                'estudiante_id' => (int) $data['estudiante_id'],
                'usuario_prestamo_id' => $this->nullableInt($data['usuario_id'] ?? null),
                'fecha_prestamo' => $data['fecha_prestamo'] ?? null,
                'fecha_limite' => $data['fecha_limite'],
                'observaciones' => $data['observaciones'] ?? null,
            ]);

            $id = (int) $statement->fetchColumn();

            $this->pdo
                ->prepare('UPDATE libros SET disponibles = disponibles - 1, updated_at = NOW() WHERE id = :id')
                ->execute(['id' => (int) $data['libro_id']]);

            $this->pdo->commit();

            return $this->find($id);
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function returnBook(int $id, array $data): array
    {
        $this->pdo->beginTransaction();

        try {
            $statement = $this->pdo->prepare("
                SELECT *
                FROM prestamos
                WHERE id = :id
                FOR UPDATE
            ");
            $statement->execute(['id' => $id]);
            $loan = $statement->fetch();

            if ($loan === false) {
                Response::error('Préstamo no encontrado', 404);
            }

            if ($loan['fecha_devolucion'] !== null) {
                Response::error('El préstamo ya fue devuelto', 409);
            }

            $this->pdo->prepare("
                UPDATE prestamos
                SET
                    usuario_devolucion_id = :usuario_devolucion_id,
                    fecha_devolucion = COALESCE(CAST(:fecha_devolucion AS date), CURRENT_DATE),
                    estado = 'devuelto',
                    estado_ejemplar = :estado_ejemplar,
                    observaciones = COALESCE(:observaciones, observaciones),
                    updated_at = NOW()
                WHERE id = :id
            ")->execute([
                'id' => $id,
                'usuario_devolucion_id' => $this->nullableInt($data['usuario_id'] ?? null),
                'fecha_devolucion' => $data['fecha_devolucion'] ?? null,
                'estado_ejemplar' => $data['estado_ejemplar'] ?? 'bueno',
                'observaciones' => $data['observaciones'] ?? null,
            ]);

            $this->pdo->prepare("
                UPDATE libros
                SET disponibles = LEAST(total_ejemplares, disponibles + 1), updated_at = NOW()
                WHERE id = :libro_id
            ")->execute(['libro_id' => $loan['libro_id']]);

            $this->pdo->commit();

            return $this->find($id);
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * @param array<string,mixed> $query
     * @return list<array<string,mixed>>
     */
    public function returns(array $query = []): array
    {
        $query['estado'] = 'devuelto';

        return $this->list($query);
    }

    private function baseSelect(): string
    {
        return "
            SELECT
                p.*,
                l.titulo AS libro,
                l.isbn,
                e.nombre AS estudiante,
                e.matricula,
                up.nombre AS usuario_prestamo,
                ud.nombre AS usuario_devolucion,
                CASE
                    WHEN p.fecha_devolucion IS NULL AND p.fecha_limite < CURRENT_DATE THEN 'vencido'
                    ELSE p.estado
                END AS estado_calculado
            FROM prestamos p
            INNER JOIN libros l ON l.id = p.libro_id
            INNER JOIN estudiantes e ON e.id = p.estudiante_id
            LEFT JOIN usuarios up ON up.id = p.usuario_prestamo_id
            LEFT JOIN usuarios ud ON ud.id = p.usuario_devolucion_id
        ";
    }

    /**
     * @return array{id:int,disponibles:int}
     */
    private function lockedBook(int $id): array
    {
        $statement = $this->pdo->prepare('SELECT id, disponibles FROM libros WHERE id = :id AND activo = true FOR UPDATE');
        $statement->execute(['id' => $id]);
        $book = $statement->fetch();

        if ($book === false) {
            Response::error('Libro no encontrado o inactivo', 404);
        }

        return [
            'id' => (int) $book['id'],
            'disponibles' => (int) $book['disponibles'],
        ];
    }

    private function ensureActiveStudent(int $id): void
    {
        $statement = $this->pdo->prepare('SELECT id FROM estudiantes WHERE id = :id AND activo = true');
        $statement->execute(['id' => $id]);

        if ($statement->fetchColumn() === false) {
            Response::error('Estudiante no encontrado o inactivo', 404);
        }
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
