<?php

require_once __DIR__ . '/../api/config.php';
require_once __DIR__ . '/../models/Client.php';

class ClientsController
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
            $this->ensureTable();

            switch ($method) {
                case 'GET':
                    $this->index();
                    break;
                case 'POST':
                    $this->store();
                    break;
                case 'PUT':
                case 'PATCH':
                    $this->update();
                    break;
                case 'DELETE':
                    $this->destroy();
                    break;
                default:
                    json_response(['success' => false, 'message' => 'Method not allowed'], 405);
            }
        } catch (Throwable $e) {
            json_response(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    private function ensureTable(): void
    {
        try {
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS clientes (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                nombre VARCHAR(120) NOT NULL,
                apellido VARCHAR(120) NOT NULL,
                cedula VARCHAR(32) NOT NULL,
                telefono VARCHAR(60) DEFAULT NULL,
                email VARCHAR(190) DEFAULT NULL,
                direccion VARCHAR(255) DEFAULT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_clientes_cedula (cedula),
                UNIQUE KEY uq_clientes_email (email)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        } catch (Throwable $e) {
            // ignorar error al crear tabla
        }
    }

    private function index(): void
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : null;

        $model = new Client($this->pdo);

        if ($id) {
            $row = $model->find($id);
            json_response(['success' => true, 'data' => $row]);
        } else {
            $rows = $model->all();
            json_response(['success' => true, 'data' => $rows]);
        }
    }

    private function store(): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?: [];

        $nombre = trim($input['nombre'] ?? '');
        $apellido = trim($input['apellido'] ?? '');
        $cedula = trim($input['cedula'] ?? '');
        $telefono = trim($input['telefono'] ?? '');
        $email = trim($input['email'] ?? '');
        $direccion = trim($input['direccion'] ?? '');
        $is_active = isset($input['is_active']) ? ((int)$input['is_active'] ? 1 : 0) : 1;

        if ($nombre === '' || $apellido === '' || $cedula === '') {
            json_response(['success' => false, 'message' => 'nombre, apellido y cedula son requeridos'], 400);
        }

        $model = new Client($this->pdo);
        $id = $model->create([
            'nombre' => $nombre,
            'apellido' => $apellido,
            'cedula' => $cedula,
            'telefono' => $telefono,
            'email' => $email,
            'direccion' => $direccion,
            'is_active' => $is_active,
        ]);

        json_response(['success' => true, 'id' => $id]);
    }

    private function update(): void
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if (!$id) {
            json_response(['success' => false, 'message' => 'id is required'], 400);
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: [];

        $data = [
            'nombre' => array_key_exists('nombre', $input) ? trim((string)$input['nombre']) : null,
            'apellido' => array_key_exists('apellido', $input) ? trim((string)$input['apellido']) : null,
            'cedula' => array_key_exists('cedula', $input) ? trim((string)$input['cedula']) : null,
            'telefono' => array_key_exists('telefono', $input) ? trim((string)$input['telefono']) : null,
            'email' => array_key_exists('email', $input) ? trim((string)$input['email']) : null,
            'direccion' => array_key_exists('direccion', $input) ? trim((string)$input['direccion']) : null,
            'is_active' => array_key_exists('is_active', $input) ? ((int)$input['is_active'] ? 1 : 0) : null,
        ];

        if ($data['nombre'] === null && $data['apellido'] === null && $data['cedula'] === null &&
            $data['telefono'] === null && $data['email'] === null && $data['direccion'] === null &&
            $data['is_active'] === null) {
            json_response(['success' => false, 'message' => 'no fields to update'], 400);
        }

        $model = new Client($this->pdo);
        $model->update($id, $data);

        json_response(['success' => true]);
    }

    private function destroy(): void
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if (!$id) {
            json_response(['success' => false, 'message' => 'id is required'], 400);
        }

        $model = new Client($this->pdo);
        $model->delete($id);

        json_response(['success' => true]);
    }
}
