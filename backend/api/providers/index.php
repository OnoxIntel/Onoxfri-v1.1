<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../controllers/ProvidersController.php';

$pdo = db();

$controller = new ProvidersController($pdo);
$controller->handleRequest();
