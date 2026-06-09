<?php

declare(strict_types=1);

namespace Biblioteca;

use PDO;

final class CrudRepository
{
    /**
     * @param array<string,mixed> $config
     */
    public function __construct(
        private readonly PDO $pdo,
        private readonly array $config
    ) {
    }

    /**
     * @param array<string,mixed> $query
     * @return array<string,mixed>
     */
    public function list(array $query): array
    {
        $params = [];
        $where = $this->buildSearchWhere((string) ($query['q'] ?? ''), $params);

        if (($this->config['table'] ?? '') === 'libros' && isset($query['disponibles'])) {
            $where[] = 'l.disponibles > 0 AND l.activo = true';
        }

        $sql = $this->selectSql();
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY ' . $this->config['order'];

        $limit = min(max((int) ($query['limit'] ?? 50), 1), 100);
        $offset = max((int) ($query['offset'] ?? 0), 0);
        $sql .= ' LIMIT :limit OFFSET :offset';

        $statement = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'data' => $statement->fetchAll(),
            'meta' => [
                'limit' => $limit,
                'offset' => $offset,
            ],
        ];
    }

    /**
     * @return array<string,mixed>|null
     */
    public function find(int $id): ?array
    {
        $sql = $this->selectSql() . ' WHERE ' . $this->config['idColumn'] . ' = :id';
        $statement = $this->pdo->prepare($sql);
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function create(array $data): array
    {
        $data = $this->normalizeData($data);
        $this->validateRequired($data);
        $data = $this->onlyAllowedColumns($data);

        if ($data === []) {
            Response::error('No hay datos válidos para registrar', 422);
        }

        $columns = array_keys($data);
        $fields = implode(', ', $columns);
        $placeholders = ':' . implode(', :', $columns);

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s) RETURNING id',
            $this->config['table'],
            $fields,
            $placeholders
        );

        $statement = $this->pdo->prepare($sql);
        $statement->execute($data);
        $id = (int) $statement->fetchColumn();

        return $this->find($id) ?? ['id' => $id];
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function update(int $id, array $data): array
    {
        $data = $this->normalizeData($data);
        $data = $this->onlyAllowedColumns($data);

        if ($data === []) {
            Response::error('No hay datos válidos para actualizar', 422);
        }

        $sets = [];
        foreach (array_keys($data) as $column) {
            $sets[] = $column . ' = :' . $column;
        }

        $data['id'] = $id;

        $sql = sprintf(
            'UPDATE %s SET %s, updated_at = NOW() WHERE id = :id RETURNING id',
            $this->config['table'],
            implode(', ', $sets)
        );

        $statement = $this->pdo->prepare($sql);
        $statement->execute($data);

        if ($statement->rowCount() === 0) {
            Response::error('Registro no encontrado', 404);
        }

        return $this->find($id) ?? ['id' => $id];
    }

    public function delete(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM ' . $this->config['table'] . ' WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    private function selectSql(): string
    {
        return sprintf(
            'SELECT %s FROM %s',
            $this->config['select'],
            $this->config['from']
        );
    }

    /**
     * @param array<string,string> $params
     * @return list<string>
     */
    private function buildSearchWhere(string $search, array &$params): array
    {
        $search = trim($search);
        if ($search === '' || empty($this->config['search'])) {
            return [];
        }

        $params[':q'] = '%' . $search . '%';
        $parts = [];

        foreach ($this->config['search'] as $column) {
            $parts[] = 'CAST(' . $column . ' AS TEXT) ILIKE :q';
        }

        return ['(' . implode(' OR ', $parts) . ')'];
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private function normalizeData(array $data): array
    {
        if (($this->config['table'] ?? '') === 'usuarios' && isset($data['password'])) {
            $data['password_hash'] = password_hash((string) $data['password'], PASSWORD_DEFAULT);
            unset($data['password']);
        }

        return $data;
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private function onlyAllowedColumns(array $data): array
    {
        $allowed = array_flip($this->config['columns']);

        return array_intersect_key($data, $allowed);
    }

    /**
     * @param array<string,mixed> $data
     */
    private function validateRequired(array $data): void
    {
        foreach (($this->config['required'] ?? []) as $field) {
            if (!isset($data[$field]) || trim((string) $data[$field]) === '') {
                Response::error('El campo "' . $field . '" es obligatorio', 422);
            }
        }
    }
}
