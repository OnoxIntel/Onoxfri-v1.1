<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../models/Pedido.php';

try {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'DELETE') {
        json_response(['success' => false, 'message' => 'Method not allowed'], 405);
    }

    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) {
        json_response(['success' => false, 'message' => 'ID inválido'], 422);
    }

    $pdo = db();
    $model = new Pedido($pdo);

    if (!$model->find($id)) {
        json_response(['success' => false, 'message' => 'Pedido no encontrado'], 404);
    }

    $model->delete($id);

    json_response(['success' => true]);
} catch (PDOException $e) {
    json_response(['success' => false, 'message' => 'DB Error: ' . $e->getMessage()], 500);
} catch (Throwable $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 500);
}
