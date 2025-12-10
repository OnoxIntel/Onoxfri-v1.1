<?php

class Pedido
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function all(): array
    {
        $sql = 'SELECT 
                    p.id,
                    p.company_id,
                    p.service_id,
                    p.tipo_id,
                    tm.nombre AS tipo_nombre,
                    pr.sku AS service_codigo,
                    pr.name AS service_nombre,
                    pr.price AS precio_unitario,
                    p.cliente_nombre,
                    p.proveedor_nombre,
                    p.fecha_pedido,
                    p.fecha_entrega,
                    p.created_at,
                    p.updated_at
                FROM pedidos p
                LEFT JOIN products pr ON pr.id = p.service_id
                LEFT JOIN tipos_movimiento tm ON tm.id = p.tipo_id
                ORDER BY p.created_at DESC, p.id DESC';

        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $sql = 'SELECT 
                    p.id,
                    p.company_id,
                    p.service_id,
                    p.tipo_id,
                    tm.nombre AS tipo_nombre,
                    pr.sku AS service_codigo,
                    pr.name AS service_nombre,
                    pr.price AS precio_unitario,
                    p.cliente_nombre,
                    p.proveedor_nombre,
                    p.fecha_pedido,
                    p.fecha_entrega,
                    p.created_at,
                    p.updated_at
                FROM pedidos p
                LEFT JOIN products pr ON pr.id = p.service_id
                LEFT JOIN tipos_movimiento tm ON tm.id = p.tipo_id
                WHERE p.id = ?
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $companyId        = isset($data['company_id']) ? (int)$data['company_id'] : 1;
        $serviceId        = isset($data['service_id']) ? (int)$data['service_id'] : 0;
        $tipoId           = isset($data['tipo_id']) && $data['tipo_id'] !== '' ? (int)$data['tipo_id'] : null;
        $clienteNombre    = isset($data['cliente_nombre']) ? trim((string)$data['cliente_nombre']) : null;
        $proveedorNombre  = isset($data['proveedor_nombre']) ? trim((string)$data['proveedor_nombre']) : null;
        $fechaPedido      = isset($data['fecha_pedido']) && $data['fecha_pedido'] !== '' ? $data['fecha_pedido'] : null;
        $fechaEntrega     = isset($data['fecha_entrega']) && $data['fecha_entrega'] !== '' ? $data['fecha_entrega'] : null;

        // Ya no se persiste precio_unitario ni notas en pedidos.
        $stmt = $this->pdo->prepare('INSERT INTO pedidos (
                company_id, service_id, tipo_id, cliente_nombre, proveedor_nombre,
                fecha_pedido, fecha_entrega,
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())');

        $stmt->execute([
            $companyId,
            $serviceId,
            $tipoId,
            $clienteNombre,
            $proveedorNombre,
            $fechaPedido,
            $fechaEntrega,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $companyId        = isset($data['company_id']) ? (int)$data['company_id'] : 1;
        $serviceId        = isset($data['service_id']) ? (int)$data['service_id'] : 0;
        $tipoId           = isset($data['tipo_id']) && $data['tipo_id'] !== '' ? (int)$data['tipo_id'] : null;
        $clienteNombre    = isset($data['cliente_nombre']) ? trim((string)$data['cliente_nombre']) : null;
        $proveedorNombre  = isset($data['proveedor_nombre']) ? trim((string)$data['proveedor_nombre']) : null;
        $fechaPedido      = isset($data['fecha_pedido']) && $data['fecha_pedido'] !== '' ? $data['fecha_pedido'] : null;
        $fechaEntrega     = isset($data['fecha_entrega']) && $data['fecha_entrega'] !== '' ? $data['fecha_entrega'] : null;

        $stmt = $this->pdo->prepare('UPDATE pedidos SET
                company_id = ?,
                service_id = ?,
                tipo_id = ?,
                cliente_nombre = ?,
                proveedor_nombre = ?,
                fecha_pedido = ?,
                fecha_entrega = ?,
                updated_at = NOW()
            WHERE id = ?');

        return $stmt->execute([
            $companyId,
            $serviceId,
            $tipoId,
            $clienteNombre,
            $proveedorNombre,
            $fechaPedido,
            $fechaEntrega,
            $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM pedidos WHERE id = ?');
        return $stmt->execute([$id]);
    }
}
