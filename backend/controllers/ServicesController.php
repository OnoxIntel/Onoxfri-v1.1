<?php

require_once __DIR__ . '/../api/config.php';
require_once __DIR__ . '/../models/Product.php';

class ServicesController
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function handleRequest(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        try {
            switch ($method) {
                case 'GET':
                    $this->index();
                    break;
                case 'POST':
                    $this->store();
                    break;
                case 'PUT':
                case 'PATCH':
                    $this->update();
                    break;
                case 'DELETE':
                    $this->destroy();
                    break;
                default:
                    json_response(['success' => false, 'message' => 'Method not allowed'], 405);
            }
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            json_response(['success' => false, 'message' => 'DB Error: ' . $e->getMessage()], 500);
        } catch (Throwable $e) {
            json_response(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    private function index(): void
    {
        $model = new Product($this->pdo);
        $rows = $model->all();

        $data = array_map(function ($r) {
            return [
                'id' => (int)$r['id'],
                'codigo' => $r['sku'] ?? null,
                'nombre' => $r['name'],
                'precio' => (float)$r['price'],
                'stock_minimo' => isset($r['min_stock']) ? (int)$r['min_stock'] : 0,
                'low_stock_level' => isset($r['low_stock_level']) ? (int)$r['low_stock_level'] : null,
                'no_stock_level' => isset($r['no_stock_level']) ? (int)$r['no_stock_level'] : null,
                'activo' => (int)$r['is_active'] === 1,
                'categoria' => $r['category_name'] ?? '-',
                'category_id' => isset($r['category_id']) ? (int)$r['category_id'] : null,
                'supplier_id' => isset($r['supplier_id']) ? (int)$r['supplier_id'] : null,
                'proveedor' => $r['provider_name'] ?? null,
                'stock' => (int)$r['stock'],
                'entradas' => isset($r['entradas']) ? (int)$r['entradas'] : 0,
                'salidas' => isset($r['salidas']) ? (int)$r['salidas'] : 0,
            ];
        }, $rows);

        json_response(['success' => true, 'data' => $data]);
    }

    private function store(): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];

        $nombre = trim($input['nombre'] ?? '');
        $codigo = trim($input['codigo'] ?? '');
        $precio = isset($input['precio']) ? (float)$input['precio'] : 0.0;
        $stock = isset($input['stock']) ? (int)$input['stock'] : 0;
        $stockMin = isset($input['stock_minimo']) ? (int)$input['stock_minimo'] : 0;
        $activo = !empty($input['activo']) ? 1 : 0;
        $categoryId = isset($input['category_id']) && $input['category_id'] !== '' ? (int)$input['category_id'] : null;
        $supplierId = isset($input['supplier_id']) && $input['supplier_id'] !== '' ? (int)$input['supplier_id'] : null;

        if ($nombre === '') {
            json_response(['success' => false, 'message' => 'El nombre es requerido'], 400);
        }
        if ($codigo === '') {
            json_response(['success' => false, 'message' => 'El código es requerido'], 400);
        }
        $model = new Product($this->pdo);
        $id = $model->create($input);

        json_response(['success' => true, 'id' => $id]);
    }

    private function update(): void
    {
        if (!isset($_GET['id'])) {
            json_response(['success' => false, 'message' => 'Falta id'], 400);
        }

        $id = (int)$_GET['id'];

        $stmtCheck = $this->pdo->prepare('SELECT id, min_stock, supplier_id FROM products WHERE id = ? LIMIT 1');
        $stmtCheck->execute([$id]);
        $existing = $stmtCheck->fetch();

        if (!$existing) {
            json_response(['success' => false, 'message' => 'No encontrado'], 404);
        }

        $input = json_decode(file_get_contents('php://input'), true) ?? [];

        $model = new Product($this->pdo);
        $model->update($id, $input, $existing ?: null);

        json_response(['success' => true]);
    }

    private function destroy(): void
    {
        if (!isset($_GET['id'])) {
            json_response(['success' => false, 'message' => 'Falta id'], 400);
        }

        $id = (int)$_GET['id'];

        $log = $this->pdo->prepare('INSERT INTO activity_log (event_type, message, product_id) VALUES (?, ?, ?)');
        $log->execute(['product_deleted', 'Producto eliminado ID ' . $id, $id]);

        $model = new Product($this->pdo);
        $model->delete($id);

        json_response(['success' => true]);
    }
}
