<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../controllers/ClientsController.php';

$pdo = db();

$controller = new ClientsController($pdo);
$controller->handleRequest();
