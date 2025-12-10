<?php

class Product
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function all(): array
    {
        $stmt = $this->pdo->query(
            'SELECT 
                p.id,
                p.sku,
                p.name,
                p.price,
                p.min_stock,
                p.low_stock_level,
                p.no_stock_level,
                p.is_active,
                p.category_id,
                c.name AS category_name,
                COALESCE(s.quantity_on_hand, 0) AS stock,
                COALESCE(s.entradas, 0) AS entradas,
                COALESCE(s.salidas, 0) AS salidas
             FROM products p
             LEFT JOIN stock_levels s ON s.product_id = p.id
             LEFT JOIN categories c ON c.id = p.category_id
             ORDER BY p.id DESC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT 
                p.id,
                p.sku,
                p.name,
                p.price,
                p.min_stock,
                p.low_stock_level,
                p.no_stock_level,
                p.is_active,
                p.category_id,
                c.name AS category_name,
                COALESCE(s.quantity_on_hand, 0) AS stock,
                COALESCE(s.entradas, 0) AS entradas,
                COALESCE(s.salidas, 0) AS salidas
             FROM products p
             LEFT JOIN stock_levels s ON s.product_id = p.id
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $nombre = trim($data['nombre'] ?? '');
        $codigo = trim($data['codigo'] ?? '');
        $precio = isset($data['precio']) ? (float)$data['precio'] : 0.0;
        $stock = isset($data['stock']) ? (int)$data['stock'] : 0;
        $stockMin = isset($data['stock_minimo']) ? (int)$data['stock_minimo'] : 0;
        $lowStockLevel = array_key_exists('low_stock_level', $data) && $data['low_stock_level'] !== '' ? (int)$data['low_stock_level'] : null;
        $noStockLevel = array_key_exists('no_stock_level', $data) && $data['no_stock_level'] !== '' ? (int)$data['no_stock_level'] : null;
        $activo = !empty($data['activo']) ? 1 : 0;
        $categoryId = isset($data['category_id']) && $data['category_id'] !== '' ? (int)$data['category_id'] : null;

        $this->pdo->beginTransaction();

        $stmt = $this->pdo->prepare('INSERT INTO products (sku, name, category_id, price, cost, min_stock, low_stock_level, no_stock_level, is_active, created_at) VALUES (?, ?, ?, ?, 0, ?, ?, ?, ?, NOW())');
        $stmt->execute([$codigo, $nombre, $categoryId, $precio, $stockMin, $lowStockLevel, $noStockLevel, $activo]);
        $id = (int)$this->pdo->lastInsertId();

        $stmtStock = $this->pdo->prepare('INSERT INTO stock_levels (product_id, quantity_on_hand, reserved, updated_at) VALUES (?, ?, 0, NOW())
            ON DUPLICATE KEY UPDATE quantity_on_hand = VALUES(quantity_on_hand), updated_at = NOW()');
        $stmtStock->execute([$id, $stock]);

        $log = $this->pdo->prepare('INSERT INTO activity_log (event_type, message, product_id) VALUES (?, ?, ?)');
        $log->execute(['product_created', 'Producto creado: ' . $nombre, $id]);
        $log->execute(['stock_set', 'Stock inicial establecido a ' . $stock, $id]);
        if ($stock === 0) {
            $log->execute(['stock_out', 'Stock agotado al crear', $id]);
        } elseif ($stock <= $stockMin) {
            $log->execute(['stock_low', 'Stock bajo al crear (<= min)', $id]);
        }

        $this->pdo->commit();

        return $id;
    }

    public function update(int $id, array $data, ?array $existing = null): void
    {
        $fields = [];
        $params = [];

        if (isset($data['codigo'])) {
            $fields[] = 'sku = ?';
            $params[] = trim((string)$data['codigo']);
        }
        if (isset($data['nombre'])) {
            $fields[] = 'name = ?';
            $params[] = trim((string)$data['nombre']);
        }
        if (isset($data['precio'])) {
            $fields[] = 'price = ?';
            $params[] = (float)$data['precio'];
        }
        if (isset($data['stock_minimo'])) {
            $fields[] = 'min_stock = ?';
            $params[] = (int)$data['stock_minimo'];
        }
        if (array_key_exists('low_stock_level', $data)) {
            $fields[] = 'low_stock_level = ?';
            $params[] = ($data['low_stock_level'] !== '' ? (int)$data['low_stock_level'] : null);
        }
        if (array_key_exists('no_stock_level', $data)) {
            $fields[] = 'no_stock_level = ?';
            $params[] = ($data['no_stock_level'] !== '' ? (int)$data['no_stock_level'] : null);
        }
        if (isset($data['activo'])) {
            $fields[] = 'is_active = ?';
            $params[] = !empty($data['activo']) ? 1 : 0;
        }
        if (array_key_exists('category_id', $data)) {
            $fields[] = 'category_id = ?';
            $params[] = ($data['category_id'] !== '' ? (int)$data['category_id'] : null);
        }
        // supplier_id eliminado de products: no se actualiza más aquí

        if (!empty($fields)) {
            $sql = 'UPDATE products SET ' . implode(', ', $fields) . ' WHERE id = ?';
            $params[] = $id;
            $stmtUpd = $this->pdo->prepare($sql);
            $stmtUpd->execute($params);

            $log = $this->pdo->prepare('INSERT INTO activity_log (event_type, message, product_id) VALUES (?, ?, ?)');
            $log->execute(['product_updated', 'Producto actualizado', $id]);
        }

        if (isset($data['stock']) || isset($data['entradas']) || isset($data['salidas'])) {
            try {
                if ($existing === null) {
                    $stmtCheck = $this->pdo->prepare('SELECT id, min_stock FROM products WHERE id = ? LIMIT 1');
                    $stmtCheck->execute([$id]);
                    $existing = $stmtCheck->fetch(PDO::FETCH_ASSOC) ?: ['min_stock' => 0];
                }

                $oldStockStmt = $this->pdo->prepare('SELECT quantity_on_hand, entradas, salidas FROM stock_levels WHERE product_id = ?');
                $oldStockStmt->execute([$id]);
                $oldRow = $oldStockStmt->fetch(PDO::FETCH_ASSOC);
                $oldStock = $oldRow ? (int)$oldRow['quantity_on_hand'] : 0;
                $oldEntradas = $oldRow ? (int)($oldRow['entradas'] ?? 0) : 0;
                $oldSalidas = $oldRow ? (int)($oldRow['salidas'] ?? 0) : 0;

                $newStock = isset($data['stock']) ? (int)$data['stock'] : $oldStock;
                $newMin = isset($data['stock_minimo']) ? (int)$data['stock_minimo'] : (int)$existing['min_stock'];
                $newEntradas = isset($data['entradas']) ? (int)$data['entradas'] : $oldEntradas;
                $newSalidas = isset($data['salidas']) ? (int)$data['salidas'] : $oldSalidas;

                if ($oldRow) {
                    $stmtStock = $this->pdo->prepare('UPDATE stock_levels SET quantity_on_hand = ?, entradas = ?, salidas = ?, updated_at = NOW() WHERE product_id = ?');
                    $stmtStock->execute([$newStock, $newEntradas, $newSalidas, $id]);
                } else {
                    $stmtStock = $this->pdo->prepare('INSERT INTO stock_levels (product_id, quantity_on_hand, reserved, entradas, salidas, updated_at) VALUES (?, ?, 0, ?, ?, NOW())');
                    $stmtStock->execute([$id, $newStock, $newEntradas, $newSalidas]);
                }

                if (isset($data['stock'])) {
                    $log = $this->pdo->prepare('INSERT INTO activity_log (event_type, message, product_id) VALUES (?, ?, ?)');
                    $log->execute(['stock_updated', 'Stock actualizado de ' . $oldStock . ' a ' . $newStock, $id]);

                    if ($newStock === 0 && $oldStock > 0) {
                        $log->execute(['stock_out', 'Stock agotado', $id]);
                    }
                    if ($newStock <= $newMin && $oldStock > $newMin) {
                        $log->execute(['stock_low', 'Stock bajo (<= min)', $id]);
                    }
                    if ($newStock > $newMin && $oldStock <= $newMin) {
                        $log->execute(['stock_recovered', 'Stock recuperado (> min)', $id]);
                    }
                }
            } catch (\PDOException $e) {
                // Si hay error con columnas de stock_levels (por ejemplo, entradas/salidas no existen),
                // no rompemos la actualización del producto para evitar error 500 en /services.
            }
        }
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM products WHERE id = ?');
        $stmt->execute([$id]);
    }
}
