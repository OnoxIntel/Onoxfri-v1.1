<?php

require_once __DIR__ . '/../config.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['success' => false, 'message' => 'Method not allowed'], 405);
    }

    $pdo = db();

    // id de empresa: desde query ?id=... (como lo envía el frontend)
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) {
        json_response(['success' => false, 'message' => 'ID de empresa inválido'], 400);
    }

    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    if (!is_array($input)) {
        json_response(['success' => false, 'message' => 'Payload inválido'], 400);
    }

    // Campos permitidos para actualizar
    $fieldsMap = [
        'nombre_empresa' => 'nombre_empresa',
        'slogan'         => 'slogan',
        'logo_url'       => 'logo_url',
        'ubicacion'      => 'ubicacion',
        'fundacion'      => 'fundacion',
        'empleados'      => 'empleados',
        'ruc'            => 'ruc',
        'email'          => 'email',
        'telefono'       => 'telefono',
        'website'        => 'website',
        'direccion'      => 'direccion',
        'descripcion'    => 'descripcion',
    ];

    $setParts = [];
    $params   = [];

    foreach ($fieldsMap as $inputKey => $column) {
        if (array_key_exists($inputKey, $input)) {
            $setParts[] = "$column = ?";
            $params[] = $input[$inputKey];
        }
    }

    if (empty($setParts)) {
        json_response(['success' => false, 'message' => 'No hay campos para actualizar'], 400);
    }

    $params[] = $id;
    $sql = 'UPDATE empresas SET ' . implode(', ', $setParts) . ' WHERE id = ?';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    // Devolver la empresa actualizada
    $stmt = $pdo->prepare('SELECT * FROM empresas WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        json_response(['success' => false, 'message' => 'Empresa no encontrada tras actualizar'], 404);
    }

    json_response(['success' => true, 'data' => $row]);
} catch (Throwable $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 500);
}
