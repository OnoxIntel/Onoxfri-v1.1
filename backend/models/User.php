<?php

class User
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function all(): array
    {
        $stmt = $this->pdo->query('SELECT id, nombre, apellido, email, nombre_usuario, role_id, is_active, created_at FROM users ORDER BY id DESC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, nombre, apellido, email, nombre_usuario, role_id, is_active, created_at FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $nombre = trim($data['nombre'] ?? '');
        $apellido = trim($data['apellido'] ?? '');
        $email = trim($data['email'] ?? '');
        $nombre_usuario = trim($data['nombre_usuario'] ?? '');
        $password = (string)($data['password'] ?? '');
        $role_id = (int)($data['role_id'] ?? 3);

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $this->pdo->prepare('INSERT INTO users (nombre, apellido, email, nombre_usuario, password, role_id) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$nombre, $apellido, $email, $nombre_usuario, $hashed_password, $role_id]);

        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $fields = [];
        $params = [];

        if (array_key_exists('nombre', $data)) {
            $fields[] = 'nombre = ?';
            $params[] = trim((string)$data['nombre']);
        }
        if (array_key_exists('apellido', $data)) {
            $fields[] = 'apellido = ?';
            $params[] = trim((string)$data['apellido']);
        }
        if (array_key_exists('email', $data)) {
            $fields[] = 'email = ?';
            $params[] = trim((string)$data['email']);
        }
        if (array_key_exists('nombre_usuario', $data)) {
            $fields[] = 'nombre_usuario = ?';
            $params[] = trim((string)$data['nombre_usuario']);
        }
        if (array_key_exists('role_id', $data)) {
            $fields[] = 'role_id = ?';
            $params[] = (int)$data['role_id'];
        }
        if (array_key_exists('is_active', $data)) {
            $fields[] = 'is_active = ?';
            $params[] = ((int)$data['is_active']) ? 1 : 0;
        }
        if (!empty($data['password'])) {
            $fields[] = 'password = ?';
            $params[] = password_hash((string)$data['password'], PASSWORD_DEFAULT);
        }

        if (empty($fields)) {
            return;
        }

        $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?';
        $params[] = $id;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);
    }
}
