<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../controllers/PagosController.php';

$pdo = db();

$controller = new PagosController($pdo);
$controller->handleRequest();
