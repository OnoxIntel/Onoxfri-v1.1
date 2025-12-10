<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../controllers/UsersController.php';

$pdo = db();

$controller = new UsersController($pdo);
$controller->handleRequest();

