<?php
declare(strict_types=1);

class DatabaseTable
{
    protected PDO $pdo;
    protected string $table;
    protected string $primaryKey;

    public function __construct(PDO $pdo, string $table, string $primaryKey)
    {
        $this->pdo = $pdo;
        $this->table = $table;
        $this->primaryKey = $primaryKey;
        $this->identifier($table);
        $this->identifier($primaryKey);
    }

    public function findAll(?string $orderBy = null, ?int $limit = null, int $offset = 0): array
    {
        $sql = 'SELECT * FROM ' . $this->identifier($this->table)
            . $this->orderClause($orderBy)
            . $this->limitClause($limit, $offset);

        return $this->query($sql)->fetchAll();
    }

    public function find(string $column, $value, ?string $orderBy = null, ?int $limit = null, int $offset = 0): array
    {
        $sql = 'SELECT * FROM ' . $this->identifier($this->table)
            . ' WHERE ' . $this->identifier($column) . ' = :value'
            . $this->orderClause($orderBy)
            . $this->limitClause($limit, $offset);

        return $this->query($sql, ['value' => $value])->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $rows = $this->find($this->primaryKey, $id);
        return $rows[0] ?? null;
    }

    public function search(string $column, string $term, ?string $orderBy = null, ?int $limit = null, int $offset = 0): array
    {
        $sql = 'SELECT * FROM ' . $this->identifier($this->table)
            . ' WHERE ' . $this->identifier($column) . ' LIKE :term'
            . $this->orderClause($orderBy)
            . $this->limitClause($limit, $offset);

        return $this->query($sql, ['term' => '%' . $this->escapeLike($term) . '%'])->fetchAll();
    }

    public function total(?string $column = null, $value = null): int
    {
        $sql = 'SELECT COUNT(*) FROM ' . $this->identifier($this->table);
        $parameters = [];

        if ($column !== null) {
            $sql .= ' WHERE ' . $this->identifier($column) . ' = :value';
            $parameters['value'] = $value;
        }

        return (int) $this->query($sql, $parameters)->fetchColumn();
    }

    public function findWhere(array $equals, string $searchColumn = '', string $term = '', ?string $orderBy = null, ?int $limit = null, int $offset = 0): array
    {
        [$where, $parameters] = $this->whereClause($equals, $searchColumn, $term);
        $sql = 'SELECT * FROM ' . $this->identifier($this->table) . $where
            . $this->orderClause($orderBy)
            . $this->limitClause($limit, $offset);

        return $this->query($sql, $parameters)->fetchAll();
    }

    public function totalWhere(array $equals, string $searchColumn = '', string $term = ''): int
    {
        [$where, $parameters] = $this->whereClause($equals, $searchColumn, $term);
        return (int) $this->query('SELECT COUNT(*) FROM ' . $this->identifier($this->table) . $where, $parameters)->fetchColumn();
    }

    public function totalSearch(string $column, string $term): int
    {
        $sql = 'SELECT COUNT(*) FROM ' . $this->identifier($this->table)
            . ' WHERE ' . $this->identifier($column) . ' LIKE :term';

        return (int) $this->query($sql, ['term' => '%' . $this->escapeLike($term) . '%'])->fetchColumn();
    }

    public function save(array $record): int
    {
        $id = $record[$this->primaryKey] ?? null;
        unset($record[$this->primaryKey]);

        if ($id === null || $id === '' || (int) $id === 0) {
            return $this->insert($record);
        }

        $this->update((int) $id, $record);
        return (int) $id;
    }

    public function delete(int $id): int
    {
        $sql = 'DELETE FROM ' . $this->identifier($this->table)
            . ' WHERE ' . $this->identifier($this->primaryKey) . ' = :id';

        return $this->query($sql, ['id' => $id])->rowCount();
    }

    private function insert(array $record): int
    {
        if ($record === []) {
            throw new InvalidArgumentException('There are no fields to insert.');
        }

        $columns = [];
        $placeholders = [];
        $parameters = [];
        foreach ($record as $column => $value) {
            $columns[] = $this->identifier((string) $column);
            $placeholders[] = ':' . $column;
            $parameters[$column] = $value;
        }

        $sql = 'INSERT INTO ' . $this->identifier($this->table)
            . ' (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $this->query($sql, $parameters);

        return (int) $this->pdo->lastInsertId();
    }

    private function update(int $id, array $record): void
    {
        if ($record === []) {
            return;
        }

        $assignments = [];
        $parameters = [];
        foreach ($record as $column => $value) {
            $assignments[] = $this->identifier((string) $column) . ' = :' . $column;
            $parameters[$column] = $value;
        }
        $parameters['primaryKey'] = $id;

        $sql = 'UPDATE ' . $this->identifier($this->table)
            . ' SET ' . implode(', ', $assignments)
            . ' WHERE ' . $this->identifier($this->primaryKey) . ' = :primaryKey';
        $this->query($sql, $parameters);
    }

    protected function query(string $sql, array $parameters = []): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        return $statement;
    }

    protected function whereClause(array $equals, string $searchColumn, string $term): array
    {
        $conditions = [];
        $parameters = [];
        foreach ($equals as $column => $value) {
            $name = 'w' . count($parameters);
            $conditions[] = $this->identifier((string) $column) . ' = :' . $name;
            $parameters[$name] = $value;
        }
        if ($searchColumn !== '' && $term !== '') {
            $conditions[] = $this->identifier($searchColumn) . ' LIKE :term';
            $parameters['term'] = '%' . $this->escapeLike($term) . '%';
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        return [$where, $parameters];
    }

    protected function orderClause(?string $orderBy): string
    {
        if ($orderBy === null) {
            return '';
        }
        if (preg_match('/\A([A-Za-z_][A-Za-z0-9_]*)(?:\s+(ASC|DESC))?\z/i', trim($orderBy), $match) !== 1) {
            throw new InvalidArgumentException('Invalid ORDER BY value.');
        }
        return ' ORDER BY ' . $this->identifier($match[1]) . ' ' . strtoupper($match[2] ?? 'ASC');
    }

    protected function limitClause(?int $limit, int $offset): string
    {
        if ($limit === null) {
            return '';
        }
        return ' LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset);
    }

    protected function escapeLike(string $term): string
    {
        return addcslashes($term, '%_\\');
    }

    protected function identifier(string $name): string
    {
        if (preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $name) !== 1) {
            throw new InvalidArgumentException('Invalid database identifier: ' . $name);
        }
        return '`' . $name . '`';
    }
}
