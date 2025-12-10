<?php

require_once __DIR__ . '/../api/config.php';

class DashboardController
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
        // Aquí irían las consultas reales a la base de datos para obtener los KPIs.
        // Por ahora, se devuelven datos de ejemplo.
        $kpis = [
            'total' => 120, // Ejemplo: total de servicios/productos
            'valor' => '25800.50', // Ejemplo: valor total del inventario o ventas
            'pedidos' => 35, // Ejemplo: número de pedidos
            'crecimiento' => 15, // Ejemplo: crecimiento porcentual
        ];

        $data = [
            'kpis' => $kpis,
        ];

        json_response(['success' => true, 'data' => $data]);
    }
}