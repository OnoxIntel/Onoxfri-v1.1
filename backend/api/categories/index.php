<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../models/Category.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        json_response(['success' => false, 'message' => 'Method not allowed'], 405);
    }
    $pdo = db();
    $model = new Category($pdo);
    $rows = $model->all();
    $data = array_map(function($r){
        return [
            'id' => (int)$r['id'],
            'name' => $r['name'],
            'description' => $r['description'] ?? null,
            'is_active' => isset($r['is_active']) ? (int)$r['is_active'] : 1,
        ];
    }, $rows);
    json_response(['success' => true, 'data' => $data]);
} catch (PDOException $e) {
    json_response(['success' => false, 'message' => 'DB Error: ' . $e->getMessage()], 500);
} catch (Throwable $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 500);
}
