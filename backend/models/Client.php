<?php

class Client
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function all(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM clientes ORDER BY id DESC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM clientes WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $nombre = trim($data['nombre'] ?? '');
        $apellido = trim($data['apellido'] ?? '');
        $cedula = trim($data['cedula'] ?? '');
        $telefono = trim($data['telefono'] ?? '');
        $email = trim($data['email'] ?? '');
        $direccion = trim($data['direccion'] ?? '');
        $is_active = isset($data['is_active']) ? ((int)$data['is_active'] ? 1 : 0) : 1;

        $stmt = $this->pdo->prepare('INSERT INTO clientes (nombre, apellido, cedula, telefono, email, direccion, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$nombre, $apellido, $cedula, $telefono, $email, $direccion, $is_active]);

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
        if (array_key_exists('cedula', $data)) {
            $fields[] = 'cedula = ?';
            $params[] = trim((string)$data['cedula']);
        }
        if (array_key_exists('telefono', $data)) {
            $fields[] = 'telefono = ?';
            $params[] = trim((string)$data['telefono']);
        }
        if (array_key_exists('email', $data)) {
            $fields[] = 'email = ?';
            $params[] = trim((string)$data['email']);
        }
        if (array_key_exists('direccion', $data)) {
            $fields[] = 'direccion = ?';
            $params[] = trim((string)$data['direccion']);
        }
        if (array_key_exists('is_active', $data)) {
            $fields[] = 'is_active = ?';
            $params[] = ((int)$data['is_active']) ? 1 : 0;
        }

        if (empty($fields)) {
            return;
        }

        $sql = 'UPDATE clientes SET ' . implode(', ', $fields) . ' WHERE id = ?';
        $params[] = $id;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM clientes WHERE id = ?');
        $stmt->execute([$id]);
    }
}
