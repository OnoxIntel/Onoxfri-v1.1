<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../controllers/TiposMovimientoController.php';

$pdo = db();

$controller = new TiposMovimientoController($pdo);
$controller->handleRequest();
