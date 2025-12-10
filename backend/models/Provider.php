<?php

class Provider
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function all(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM providers ORDER BY id DESC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM providers WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $name = trim($data['name'] ?? '');
        $contact_name = trim($data['contact_name'] ?? '');
        $phone = trim($data['phone'] ?? '');
        $email = trim($data['email'] ?? '');
        $description = isset($data['description']) ? trim((string)$data['description']) : '';
        $logo_url = trim($data['logo_url'] ?? '');
        $logo_base64 = isset($data['logo_base64']) ? trim((string)$data['logo_base64']) : '';
        $is_active = isset($data['is_active']) ? ((int)$data['is_active'] ? 1 : 0) : 1;

        $stmt = $this->pdo->prepare('INSERT INTO providers (name, contact_name, phone, email, description, logo_url, logo_base64, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $name,
            $contact_name,
            $phone,
            $email,
            $description !== '' ? $description : null,
            $logo_url !== '' ? $logo_url : null,
            $logo_base64 !== '' ? $logo_base64 : null,
            $is_active,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $fields = [];
        $params = [];

        if (array_key_exists('name', $data)) {
            $fields[] = 'name = ?';
            $params[] = trim((string)$data['name']);
        }
        if (array_key_exists('contact_name', $data)) {
            $fields[] = 'contact_name = ?';
            $params[] = trim((string)$data['contact_name']);
        }
        if (array_key_exists('phone', $data)) {
            $fields[] = 'phone = ?';
            $params[] = trim((string)$data['phone']);
        }
        if (array_key_exists('email', $data)) {
            $fields[] = 'email = ?';
            $params[] = trim((string)$data['email']);
        }
        if (array_key_exists('description', $data)) {
            $fields[] = 'description = ?';
            $value = trim((string)$data['description']);
            $params[] = $value !== '' ? $value : null;
        }
        if (array_key_exists('logo_url', $data)) {
            $fields[] = 'logo_url = ?';
            $value = trim((string)$data['logo_url']);
            $params[] = $value !== '' ? $value : null;
        }
        if (array_key_exists('logo_base64', $data)) {
            $fields[] = 'logo_base64 = ?';
            $value64 = trim((string)$data['logo_base64']);
            $params[] = $value64 !== '' ? $value64 : null;
        }
        if (array_key_exists('is_active', $data)) {
            $fields[] = 'is_active = ?';
            $params[] = ((int)$data['is_active']) ? 1 : 0;
        }

        if (empty($fields)) {
            return;
        }

        $sql = 'UPDATE providers SET ' . implode(', ', $fields) . ' WHERE id = ?';
        $params[] = $id;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM providers WHERE id = ?');
        $stmt->execute([$id]);
    }
}
