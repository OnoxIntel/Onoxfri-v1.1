<?php

require_once __DIR__ . '/../api/config.php';
require_once __DIR__ . '/../models/Suscripcion.php';

class SuscripcionesController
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
        } catch (Throwable $e) {
            json_response(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    private function index(): void
    {
        $model = new Suscripcion($this->pdo);

        $id = isset($_GET['id']) ? (int)$_GET['id'] : null;
        if ($id) {
            $row = $model->find($id);
            json_response(['success' => true, 'data' => $row]);
            return;
        }

        $rows = $model->all();
        json_response(['success' => true, 'data' => $rows]);
    }

    private function store(): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?: [];

        $clienteId  = isset($input['cliente_id']) ? (int)$input['cliente_id'] : null;
        $servicioId = isset($input['servicio_id']) ? (int)$input['servicio_id'] : null;

        if (!$clienteId || !$servicioId) {
            json_response(['success' => false, 'message' => 'cliente_id y servicio_id son requeridos'], 400);
        }

        $model = new Suscripcion($this->pdo);
        $id = $model->create($input);

        json_response(['success' => true, 'id' => $id]);
    }

    private function update(): void
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if (!$id) {
            json_response(['success' => false, 'message' => 'id is required'], 400);
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: [];

        $model = new Suscripcion($this->pdo);
        $ok = $model->update($id, $input);

        if (!$ok) {
            json_response(['success' => false, 'message' => 'No fields to update'], 400);
        }

        json_response(['success' => true]);
    }

    private function destroy(): void
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if (!$id) {
            json_response(['success' => false, 'message' => 'id is required'], 400);
        }

        $model = new Suscripcion($this->pdo);
        $model->delete($id);

        json_response(['success' => true]);
    }
}
