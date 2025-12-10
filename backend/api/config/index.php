<?php
require_once __DIR__ . '/../config.php';

// Simple file-based settings storage
$CONFIG_FILE = __DIR__ . '/config.json';

function read_settings($file): array {
    if (!file_exists($file)) {
        return [
            'empresa' => [
                'nombre' => 'Onoxfri',
                'ruc' => '',
                'telefono' => '',
                'email' => '',
                'direccion' => ''
            ],
            'apariencia' => [
                'tema' => 'dark',
                'colorPrincipal' => '#8B5CF6',
                'fontSize' => 'medium'
            ],
            'notificaciones' => [
                'stockBajo' => true,
                'nuevosPedidos' => true,
                'reportesDiarios' => false
            ],
            'seguridad' => [
                'twoFactor' => false,
                'sesionUnica' => true,
                'tiempoInactividad' => 30
            ],
        ];
    }
    $raw = file_get_contents($file);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function write_settings($file, array $data): bool {
    $dir = dirname($file);
    if (!is_dir($dir)) {
        if (!mkdir($dir, 0777, true) && !is_dir($dir)) {
            return false;
        }
    }
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    $fp = fopen($file, 'c+');
    if (!$fp) return false;
    try {
        if (!flock($fp, LOCK_EX)) { fclose($fp); return false; }
        ftruncate($fp, 0);
        fwrite($fp, $json);
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
        return true;
    } catch (Throwable $e) {
        try { fclose($fp); } catch (Throwable $e2) {}
        return false;
    }
}

try {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $settings = read_settings($CONFIG_FILE);
        json_response(['success' => true, 'data' => $settings]);
    }

    if ($method === 'POST' || $method === 'PUT') {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        if (!is_array($input)) {
            json_response(['success' => false, 'message' => 'Invalid payload'], 400);
        }
        $ok = write_settings($CONFIG_FILE, $input);
        if (!$ok) {
            json_response(['success' => false, 'message' => 'Failed to persist settings'], 500);
        }
        json_response(['success' => true]);
    }

    json_response(['success' => false, 'message' => 'Method not allowed'], 405);
} catch (Throwable $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 500);
}
