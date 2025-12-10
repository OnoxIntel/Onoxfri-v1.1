<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../models/Customer.php';

try {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        json_response(['success' => false, 'message' => 'Method not allowed'], 405);
    }

    $pdo = db();
    $model = new Customer($pdo);
    $rows = $model->all();

    $data = array_map(function ($r) {
        return [
            'id' => (int)$r['id'],
            'name' => $r['name'],
            'email' => $r['email'] ?? null,
            'phone' => $r['phone'] ?? null,
        ];
    }, $rows);

    json_response(['success' => true, 'data' => $data]);
} catch (PDOException $e) {
    json_response(['success' => false, 'message' => 'DB Error: ' . $e->getMessage()], 500);
} catch (Throwable $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 500);
}
