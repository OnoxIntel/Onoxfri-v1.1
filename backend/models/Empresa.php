<?php

class Empresa
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function create(array $data): int
    {
        $nombre_empresa = trim($data['nombre_empresa'] ?? '');
        $descripcion = array_key_exists('descripcion', $data) ? $data['descripcion'] : null;
        $usarFechaCreacion = (bool)($data['usar_fecha_creacion'] ?? false);

        if ($nombre_empresa === '') {
            throw new InvalidArgumentException('nombre_empresa is required');
        }

        if ($usarFechaCreacion) {
            $stmt = $this->pdo->prepare('INSERT INTO empresas (nombre_empresa, descripcion, fecha_creacion) VALUES (?, ?, NOW())');
            $stmt->execute([$nombre_empresa, $descripcion]);
        } else {
            $stmt = $this->pdo->prepare('INSERT INTO empresas (nombre_empresa, descripcion) VALUES (?, ?)');
            $stmt->execute([$nombre_empresa, $descripcion]);
        }

        return (int)$this->pdo->lastInsertId();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM empresas WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}
