<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../models/Category.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['success' => false, 'message' => 'Method not allowed'], 405);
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
    $id = $model->create($name, $description, $isActive);
    $category = $model->find($id);

    json_response(['success' => true, 'data' => $category]);
} catch (PDOException $e) {
    json_response(['success' => false, 'message' => 'DB Error: ' . $e->getMessage()], 500);
} catch (Throwable $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 500);
}
