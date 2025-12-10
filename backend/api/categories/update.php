<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../models/Category.php';

try {

    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) {
        json_response(['success' => false, 'message' => 'ID inválido'], 422);
    }

    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $name = trim($input['name'] ?? '');
    $description = isset($input['description']) ? trim($input['description']) : null;
    $isActive = isset($input['is_active']) ? (bool)$input['is_active'] : true;

    if ($name === '') {
        json_response(['success' => false, 'message' => 'Nombre de categoría requerido'], 422);
    }

    $pdo = db();
    $model = new Category($pdo);

    if (!$model->find($id)) {
        json_response(['success' => false, 'message' => 'Categoría no encontrada'], 404);
    }

    $model->update($id, $name, $description, $isActive);
    $category = $model->find($id);

    json_response(['success' => true, 'data' => $category]);
} catch (PDOException $e) {
    json_response(['success' => false, 'message' => 'DB Error: ' . $e->getMessage()], 500);
} catch (Throwable $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 500);
}
