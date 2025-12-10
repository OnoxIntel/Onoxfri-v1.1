<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../controllers/PedidosController.php';

$pdo = db();

$controller = new PedidosController($pdo);
$controller->handleRequest();
