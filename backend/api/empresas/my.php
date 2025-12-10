<?php

require_once __DIR__ . '/../config.php';

try {
    $pdo = db();

    // Por ahora devolvemos la primera empresa que exista en la tabla.
    // Más adelante se puede filtrar por usuario autenticado.
    $stmt = $pdo->query('SELECT * FROM empresas ORDER BY id ASC LIMIT 1');
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        json_response(['success' => false, 'message' => 'Empresa no encontrada'], 404);
    }

    json_response(['success' => true, 'data' => $row]);
} catch (Throwable $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 500);
}
