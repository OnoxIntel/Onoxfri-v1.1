<?php

class Category
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function all(): array
    {
        $stmt = $this->pdo->query('SELECT id, name, description, is_active FROM categories ORDER BY name ASC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, description, is_active FROM categories WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(string $name, ?string $description, bool $isActive): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO categories (name, description, is_active) VALUES (?, ?, ?)');
        $stmt->execute([$name, $description, $isActive ? 1 : 0]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, string $name, ?string $description, bool $isActive): bool
    {
        $stmt = $this->pdo->prepare('UPDATE categories SET name = ?, description = ?, is_active = ? WHERE id = ?');
        return $stmt->execute([$name, $description, $isActive ? 1 : 0, $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM categories WHERE id = ?');
        return $stmt->execute([$id]);
    }
}
