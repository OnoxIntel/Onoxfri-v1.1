<?php

require_once __DIR__ . '/../api/config.php';
require_once __DIR__ . '/../models/Empresa.php';

try {
    $pdo = db();
    $empresaModel = new Empresa($pdo);

    // TODO: reemplazar 1 por el id de empresa asociado al usuario autenticado
    $empresaId = 1;
    $row = $empresaModel->find($empresaId);

    if (!$row) {
        json_response(['success' => false, 'message' => 'Empresa no encontrada'], 404);
    }

    json_response(['success' => true, 'data' => $row]);
} catch (Throwable $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 500);
}
