<?php

declare(strict_types=1);

namespace Biblioteca;

use PDO;

final class ReportController
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return array<string,mixed>
     */
    public function summary(): array
    {
        $statement = $this->pdo->query("
            SELECT
                (SELECT COUNT(*) FROM libros) AS total_libros,
                (SELECT COALESCE(SUM(disponibles), 0) FROM libros WHERE activo = true) AS libros_disponibles,
                (SELECT COUNT(*) FROM autores) AS total_autores,
                (SELECT COUNT(*) FROM categorias) AS total_categorias,
                (SELECT COUNT(*) FROM estudiantes WHERE activo = true) AS estudiantes_activos,
                (SELECT COUNT(*) FROM prestamos WHERE fecha_devolucion IS NULL) AS prestamos_activos,
                (SELECT COUNT(*) FROM prestamos WHERE fecha_devolucion IS NULL AND fecha_limite < CURRENT_DATE) AS prestamos_vencidos,
                (SELECT COUNT(*) FROM prestamos WHERE fecha_devolucion = CURRENT_DATE) AS devoluciones_hoy
        ");

        return $statement->fetch() ?: [];
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function loans(): array
    {
        $statement = $this->pdo->query("
            SELECT estado_calculado AS estado, COUNT(*) AS total
            FROM (
                SELECT
                    CASE
                        WHEN fecha_devolucion IS NULL AND fecha_limite < CURRENT_DATE THEN 'vencido'
                        ELSE estado
                    END AS estado_calculado
                FROM prestamos
            ) resumen
            GROUP BY estado_calculado
            ORDER BY total DESC
        ");

        return $statement->fetchAll();
    }
}
