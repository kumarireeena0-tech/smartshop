<?php

abstract class Model
{
    protected PDO $db;
    protected string $table = '';

    public function __construct()
    {
        $this->db = Database::connect();
    }

    protected function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function find(int $id): ?array
    {
        $row = $this->query("SELECT * FROM {$this->table} WHERE id = ? LIMIT 1", [$id])->fetch();
        return $row ?: null;
    }

    public function all(string $orderBy = 'id DESC'): array
    {
        return $this->query("SELECT * FROM {$this->table} ORDER BY {$orderBy}")->fetchAll();
    }

    public function insert(array $data): int
    {
        $cols = array_keys($data);
        $sql  = "INSERT INTO {$this->table} (" . implode(', ', $cols) . ') VALUES (:' . implode(', :', $cols) . ')';
        $this->query($sql, $data);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $set = implode(', ', array_map(fn($c) => "$c = :$c", array_keys($data)));
        $data['id'] = $id;
        $this->query("UPDATE {$this->table} SET {$set} WHERE id = :id", $data);
    }

    public function delete(int $id): void
    {
        $this->query("DELETE FROM {$this->table} WHERE id = ?", [$id]);
    }
}