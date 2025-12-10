<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../controllers/SuscripcionesController.php';

$pdo = db();

$controller = new SuscripcionesController($pdo);
$controller->handleRequest();
