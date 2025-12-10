<?php

class Pago
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function all(): array
    {
        $sql = 'SELECT * FROM pagos ORDER BY fecha_pago DESC, id DESC';
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM pagos WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $clienteId   = isset($data['cliente_id']) && $data['cliente_id'] !== '' ? (int)$data['cliente_id'] : null;
        $pedidoId    = isset($data['pedido_id']) && $data['pedido_id'] !== '' ? (int)$data['pedido_id'] : null;
        $tipoId      = isset($data['tipo_id']) && $data['tipo_id'] !== '' ? (int)$data['tipo_id'] : null;
        $monto         = isset($data['monto']) ? (float)$data['monto'] : 0.0;
        $metodoPago    = isset($data['metodo_pago']) ? trim((string)$data['metodo_pago']) : null;
        $detallesPago  = isset($data['detalles_pago']) ? trim((string)$data['detalles_pago']) : null;
        $tarjetaBanco  = isset($data['tarjeta_banco']) && $data['tarjeta_banco'] !== '' ? trim((string)$data['tarjeta_banco']) : null;
        $tarjetaInfo   = isset($data['tarjeta_info']) && $data['tarjeta_info'] !== '' ? trim((string)$data['tarjeta_info']) : null;
        $estado        = isset($data['estado']) ? trim((string)$data['estado']) : 'exitoso';
        $observacion   = isset($data['observaciones']) ? trim((string)$data['observaciones']) : null;
        $numeroCuota = isset($data['numero_cuota']) && $data['numero_cuota'] !== '' ? (int)$data['numero_cuota'] : null;
        $totalCuotas = isset($data['total_cuotas']) && $data['total_cuotas'] !== '' ? (int)$data['total_cuotas'] : null;

        if ($monto <= 0) {
            throw new InvalidArgumentException('El monto del pago debe ser mayor a 0');
        }

        $sql = 'INSERT INTO pagos (cliente_id, pedido_id, tipo_id, monto, metodo_pago, detalles_pago, tarjeta_banco, tarjeta_info, estado, observaciones, numero_cuota, total_cuotas, fecha_pago)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $clienteId,
            $pedidoId,
            $tipoId,
            $monto,
            $metodoPago,
            $detallesPago,
            $tarjetaBanco,
            $tarjetaInfo,
            $estado,
            $observacion,
            $numeroCuota,
            $totalCuotas,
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
        if (array_key_exists('pedido_id', $data)) {
            $fields[] = 'pedido_id = ?';
            $params[] = $data['pedido_id'] !== '' ? (int)$data['pedido_id'] : null;
        }
        if (array_key_exists('tipo_id', $data)) {
            $fields[] = 'tipo_id = ?';
            $params[] = $data['tipo_id'] !== '' ? (int)$data['tipo_id'] : null;
        }
        if (array_key_exists('monto', $data)) {
            $fields[] = 'monto = ?';
            $params[] = (float)$data['monto'];
        }
        if (array_key_exists('metodo_pago', $data)) {
            $fields[] = 'metodo_pago = ?';
            $params[] = $data['metodo_pago'] !== null ? trim((string)$data['metodo_pago']) : null;
        }
        if (array_key_exists('detalles_pago', $data)) {
            $fields[] = 'detalles_pago = ?';
            $params[] = $data['detalles_pago'] !== null ? trim((string)$data['detalles_pago']) : null;
        }
        if (array_key_exists('tarjeta_banco', $data)) {
            $fields[] = 'tarjeta_banco = ?';
            $params[] = ($data['tarjeta_banco'] ?? '') !== '' ? trim((string)$data['tarjeta_banco']) : null;
        }
        if (array_key_exists('tarjeta_info', $data)) {
            $fields[] = 'tarjeta_info = ?';
            $params[] = ($data['tarjeta_info'] ?? '') !== '' ? trim((string)$data['tarjeta_info']) : null;
        }
        if (array_key_exists('estado', $data)) {
            $fields[] = 'estado = ?';
            $params[] = $data['estado'] !== null ? trim((string)$data['estado']) : null;
        }
        if (array_key_exists('observaciones', $data)) {
            $fields[] = 'observaciones = ?';
            $params[] = $data['observaciones'] !== null ? trim((string)$data['observaciones']) : null;
        }
        if (array_key_exists('numero_cuota', $data)) {
            $fields[] = 'numero_cuota = ?';
            $params[] = $data['numero_cuota'] !== '' ? (int)$data['numero_cuota'] : null;
        }
        if (array_key_exists('total_cuotas', $data)) {
            $fields[] = 'total_cuotas = ?';
            $params[] = $data['total_cuotas'] !== '' ? (int)$data['total_cuotas'] : null;
        }

        if (empty($fields)) {
            return false;
        }

        $sql = 'UPDATE pagos SET ' . implode(', ', $fields) . ' WHERE id = ?';
        $params[] = $id;

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM pagos WHERE id = ?');
        return $stmt->execute([$id]);
    }
}
