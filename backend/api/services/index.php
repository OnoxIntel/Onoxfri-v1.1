<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../controllers/ServicesController.php';

$pdo = db();

$controller = new ServicesController($pdo);
$controller->handleRequest();
