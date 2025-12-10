<?php

class Suscripcion
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function all(): array
    {
        $sql = 'SELECT s.*, 
                       CONCAT(c.nombre, " ", c.apellido, " - ", c.cedula) AS cliente_nombre_completo,
                       p.name AS servicio_nombre
                FROM suscripciones s
                LEFT JOIN clientes c ON c.id = s.cliente_id
                LEFT JOIN products p ON p.id = s.servicio_id
                ORDER BY s.fecha_inicio DESC, s.id DESC';
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM suscripciones WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $clienteId   = isset($data['cliente_id']) && $data['cliente_id'] !== '' ? (int)$data['cliente_id'] : null;
        $servicioId  = isset($data['servicio_id']) && $data['servicio_id'] !== '' ? (int)$data['servicio_id'] : null;
        $tipoId      = isset($data['tipo_id']) && $data['tipo_id'] !== '' ? (int)$data['tipo_id'] : null;
        $fechaInicio = isset($data['fecha_inicio']) && $data['fecha_inicio'] !== '' ? $data['fecha_inicio'] : null;
        $fechaFin    = isset($data['fecha_fin']) && $data['fecha_fin'] !== '' ? $data['fecha_fin'] : null;
        $estado      = isset($data['estado']) ? trim((string)$data['estado']) : 'activa';
        $tipoPlan    = isset($data['tipo_plan']) ? trim((string)$data['tipo_plan']) : null;
        $tiempoRestanteSegundos = null;

        if (isset($data['tiempo_restante_segundos'])) {
            $tiempoRestanteSegundos = $data['tiempo_restante_segundos'] !== '' ? (int)$data['tiempo_restante_segundos'] : null;
        } elseif ($fechaFin !== null) {
            try {
                $fin = new DateTime($fechaFin . ' 23:59:59');
                $ahora = new DateTime();
                $diff = $fin->getTimestamp() - $ahora->getTimestamp();
                $tiempoRestanteSegundos = $diff > 0 ? $diff : 0;
            } catch (\Exception $e) {
                $tiempoRestanteSegundos = null;
            }
        }

        if ($clienteId === null || $servicioId === null) {
            throw new InvalidArgumentException('cliente_id y servicio_id son requeridos');
        }

        $sql = 'INSERT INTO suscripciones (cliente_id, servicio_id, tipo_id, fecha_inicio, fecha_fin, estado, tipo_plan, tiempo_restante_segundos)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $clienteId,
            $servicioId,
            $tipoId,
            $fechaInicio,
            $fechaFin,
            $estado,
            $tipoPlan,
            $tiempoRestanteSegundos,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = [];

        if (array_key_exists('cliente_id', $data)) {
            $fields[] = 'cliente_id = ?';
            $params[] = $data['cliente_id'] !== '' ? (int)$data['cliente_id'] : null;
        }
        if (array_key_exists('servicio_id', $data)) {
            $fields[] = 'servicio_id = ?';
            $params[] = $data['servicio_id'] !== '' ? (int)$data['servicio_id'] : null;
        }
        if (array_key_exists('tipo_id', $data)) {
            $fields[] = 'tipo_id = ?';
            $params[] = $data['tipo_id'] !== '' ? (int)$data['tipo_id'] : null;
        }
        if (array_key_exists('fecha_inicio', $data)) {
            $fields[] = 'fecha_inicio = ?';
            $params[] = $data['fecha_inicio'] !== '' ? $data['fecha_inicio'] : null;
        }
        if (array_key_exists('fecha_fin', $data)) {
            $fields[] = 'fecha_fin = ?';
            $params[] = $data['fecha_fin'] !== '' ? $data['fecha_fin'] : null;
        }
        if (array_key_exists('estado', $data)) {
            $fields[] = 'estado = ?';
            $params[] = $data['estado'] !== null ? trim((string)$data['estado']) : null;
        }
        if (array_key_exists('tipo_plan', $data)) {
            $fields[] = 'tipo_plan = ?';
            $params[] = $data['tipo_plan'] !== null ? trim((string)$data['tipo_plan']) : null;
        }

        // Actualizar explícitamente tiempo_restante_segundos si viene en el payload
        if (array_key_exists('tiempo_restante_segundos', $data)) {
            $fields[] = 'tiempo_restante_segundos = ?';
            $params[] = $data['tiempo_restante_segundos'] !== '' ? (int)$data['tiempo_restante_segundos'] : null;
        }

        if (empty($fields)) {
            return false;
        }

        $sql = 'UPDATE suscripciones SET ' . implode(', ', $fields) . ' WHERE id = ?';
        $params[] = $id;

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM suscripciones WHERE id = ?');
        return $stmt->execute([$id]);
    }
}
