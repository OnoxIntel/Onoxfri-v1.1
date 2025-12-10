<?php

require_once __DIR__ . '/../api/config.php';
require_once __DIR__ . '/../models/TipoMovimiento.php';

class TiposMovimientoController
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
            switch ($method) {
                case 'GET':
                    $this->index();
                    break;
                default:
                    json_response(['success' => false, 'message' => 'Method not allowed'], 405);
            }
        } catch (PDOException $e) {
            json_response(['success' => false, 'message' => 'DB Error: ' . $e->getMessage()], 500);
        } catch (Throwable $e) {
            json_response(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    private function index(): void
    {
        $model = new TipoMovimiento($this->pdo);
        $rows = $model->all();

        $data = array_map(function ($r) {
            return [
                'id' => (int)$r['id'],
                'nombre' => $r['nombre'],
            ];
        }, $rows);

        json_response(['success' => true, 'data' => $data]);
    }
}
