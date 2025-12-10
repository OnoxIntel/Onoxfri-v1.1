<?php

require_once __DIR__ . '/../api/config.php';

class ConfigController
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function handleRequest(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        try {
            if ($method === 'GET') {
                $this->index();
            } else {
                json_response(['success' => false, 'message' => 'Method not allowed'], 405);
            }
        } catch (Throwable $e) {
            json_response(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    private function index(): void
    {
        // Placeholder para futuras configuraciones
        json_response(['success' => true, 'message' => 'Config endpoint is ready.']);
    }
}