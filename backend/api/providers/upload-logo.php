<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (empty($_FILES['logo']['name'] ?? '')) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No file uploaded']);
    exit;
}

$uploadDir = __DIR__ . '/../../uploads/providers/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

$originalName = basename($_FILES['logo']['name']);
$ext = pathinfo($originalName, PATHINFO_EXTENSION);
$ext = $ext ? ('.' . preg_replace('/[^a-zA-Z0-9]/', '', $ext)) : '';
$filename = 'prov_' . time() . '_' . bin2hex(random_bytes(4)) . $ext;
$targetPath = $uploadDir . $filename;

if (!move_uploaded_file($_FILES['logo']['tmp_name'], $targetPath)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error saving file']);
    exit;
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$basePath = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');

$relativeUrl = '/backend/uploads/providers/' . $filename;
$publicUrl = $scheme . '://' . $host . $relativeUrl;

echo json_encode([
    'success' => true,
    'url' => $publicUrl,
]);
