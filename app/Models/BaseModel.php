<?php

abstract class BaseModel
{
    protected PDO $pdo;
    protected string $table;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function all(string $orderBy = '1 DESC'): array
    {
        $sql = sprintf('SELECT * FROM %s ORDER BY %s', $this->table, $orderBy);
        $stmt = $this->pdo->query($sql);

        return $stmt->fetchAll();
    }

    public function findById(int $id, string $idField = 'id'): ?array
    {
        $sql = sprintf('SELECT * FROM %s WHERE %s = :id LIMIT 1', $this->table, $idField);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function count(): int
    {
        $stmt = $this->pdo->query(sprintf('SELECT COUNT(*) AS total FROM %s', $this->table));
        $row = $stmt->fetch();

        return (int) ($row['total'] ?? 0);
    }
}
