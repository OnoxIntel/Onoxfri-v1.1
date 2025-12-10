<?php

require_once __DIR__ . '/../api/config.php';
require_once __DIR__ . '/../models/Pedido.php';

class PedidosController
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
        $model = new Pedido($this->pdo);
        $rows = $model->all();

        $data = array_map(function ($r) {
            return [
                'id' => (int)$r['id'],
                'company_id' => (int)$r['company_id'],
                'service_id' => (int)$r['service_id'],
                'tipo_id' => isset($r['tipo_id']) ? (int)$r['tipo_id'] : null,
                'tipo_nombre' => $r['tipo_nombre'] ?? null,
                'service_codigo' => $r['service_codigo'] ?? null,
                'service_nombre' => $r['service_nombre'] ?? null,
                'cliente_nombre' => $r['cliente_nombre'] ?? null,
                'proveedor_nombre' => $r['proveedor_nombre'] ?? null,
                'fecha_pedido' => $r['fecha_pedido'],
                'fecha_entrega' => $r['fecha_entrega'],
                'precio_unitario' => (float)$r['precio_unitario'],
                'created_at' => $r['created_at'],
                'updated_at' => $r['updated_at'],
            ];
        }, $rows);

        json_response(['success' => true, 'data' => $data]);
    }

    private function store(): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?: [];

        $serviceId = isset($input['service_id']) ? (int)$input['service_id'] : 0;
        if ($serviceId <= 0) {
            json_response(['success' => false, 'message' => 'service_id es requerido'], 422);
        }

        $model = new Pedido($this->pdo);
        $id = $model->create($input);
        $pedido = $model->find($id);

        json_response(['success' => true, 'data' => $pedido]);
    }

    private function update(): void
    {
        if (!isset($_GET['id'])) {
            json_response(['success' => false, 'message' => 'Falta id'], 400);
        }

        $id = (int)$_GET['id'];
        if ($id <= 0) {
            json_response(['success' => false, 'message' => 'ID inválido'], 422);
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: [];

        $serviceId = isset($input['service_id']) ? (int)$input['service_id'] : 0;
        if ($serviceId <= 0) {
            json_response(['success' => false, 'message' => 'service_id es requerido'], 422);
        }

        $model = new Pedido($this->pdo);

        if (!$model->find($id)) {
            json_response(['success' => false, 'message' => 'Pedido no encontrado'], 404);
        }

        $model->update($id, $input);
        $pedido = $model->find($id);

        json_response(['success' => true, 'data' => $pedido]);
    }

    private function destroy(): void
    {
        if (!isset($_GET['id'])) {
            json_response(['success' => false, 'message' => 'Falta id'], 400);
        }

        $id = (int)$_GET['id'];
        if ($id <= 0) {
            json_response(['success' => false, 'message' => 'ID inválido'], 422);
        }

        $model = new Pedido($this->pdo);

        if (!$model->find($id)) {
            json_response(['success' => false, 'message' => 'Pedido no encontrado'], 404);
        }

        $model->delete($id);

        json_response(['success' => true]);
    }
}
