<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../models/Pedido.php';

try {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) {
        json_response(['success' => false, 'message' => 'ID inválido'], 422);
    }

    $input = json_decode(file_get_contents('php://input'), true) ?: [];

    $serviceId = isset($input['service_id']) ? (int)$input['service_id'] : 0;
    if ($serviceId <= 0) {
        json_response(['success' => false, 'message' => 'service_id es requerido'], 422);
    }

    $pdo = db();
    $model = new Pedido($pdo);

    if (!$model->find($id)) {
        json_response(['success' => false, 'message' => 'Pedido no encontrado'], 404);
    }

    $model->update($id, $input);
    $pedido = $model->find($id);

    json_response(['success' => true, 'data' => $pedido]);
} catch (PDOException $e) {
    json_response(['success' => false, 'message' => 'DB Error: ' . $e->getMessage()], 500);
} catch (Throwable $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 500);
}
