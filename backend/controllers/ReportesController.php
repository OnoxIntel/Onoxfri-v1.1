<?php

require_once __DIR__ . '/../api/config.php';
require_once __DIR__ . '/../models/Product.php';

class ReportesController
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
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5;

        // === Inventario / Servicios (usando Product::all) ===
        $productModel = new Product($this->pdo);
        $products = $productModel->all();

        $low_stock = [];
        $out_of_stock = [];
        $top_value = [];

        foreach ($products as $row) {
            $stock = (int)($row['stock'] ?? 0);
            $min   = (int)($row['min_stock'] ?? 0);
            $price = (float)($row['price'] ?? 0);
            $valor = $stock * $price;

            if ($stock === 0) {
                $out_of_stock[] = [
                    'id'    => (int)$row['id'],
                    'name'  => $row['name'],
                    'stock' => $stock,
                ];
            } elseif ($stock <= $min) {
                $low_stock[] = [
                    'id'    => (int)$row['id'],
                    'name'  => $row['name'],
                    'stock' => $stock,
                ];
            }

            $top_value[] = [
                'id'     => (int)$row['id'],
                'name'   => $row['name'],
                'valor'  => $valor,
                'stock'  => $stock,
                'precio' => $price,
            ];
        }

        // Ordenar top_value por valor descendente y aplicar límite
        usort($top_value, static function (array $a, array $b) {
            return ($b['valor'] <=> $a['valor']);
        });
        $top_value = array_slice($top_value, 0, $limit);

        // Estructura simple de datos de reportes: solo inventario/servicios
        $data = [
            'low_stock'    => $low_stock,
            'out_of_stock' => $out_of_stock,
            'top_value'    => $top_value,
        ];

        json_response(['success' => true, 'data' => $data]);
    }
}