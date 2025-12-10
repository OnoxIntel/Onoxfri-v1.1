<?php

require_once __DIR__ . '/../api/config.php';
require_once __DIR__ . '/../models/Provider.php';

class ProvidersController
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
            // asegurar tabla (mismo comportamiento que antes)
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
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS providers (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                name VARCHAR(190) NOT NULL,
                contact_name VARCHAR(190) DEFAULT NULL,
                phone VARCHAR(60) DEFAULT NULL,
                email VARCHAR(190) DEFAULT NULL,
                description TEXT DEFAULT NULL,
                logo_url VARCHAR(255) DEFAULT NULL,
                logo_base64 LONGTEXT DEFAULT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_providers_email (email)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        } catch (Throwable $e) {
            // mismo comportamiento: ignorar error al crear tabla
        }
    }

    private function index(): void
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : null;

        $model = new Provider($this->pdo);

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

        $name = trim($input['name'] ?? '');
        $contact_name = trim($input['contact_name'] ?? '');
        $phone = trim($input['phone'] ?? '');
        $email = trim($input['email'] ?? '');
        $description = isset($input['description']) ? trim((string)$input['description']) : '';
        $logo_url = isset($input['logo_url']) ? trim((string)$input['logo_url']) : '';
        $logo_base64 = isset($input['logo_base64']) ? trim((string)$input['logo_base64']) : '';
        $is_active = isset($input['is_active']) ? ((int)$input['is_active'] ? 1 : 0) : 1;

        if ($name === '') {
            json_response(['success' => false, 'message' => 'name is required'], 400);
        }

        $model = new Provider($this->pdo);
        $id = $model->create([
            'name' => $name,
            'contact_name' => $contact_name,
            'phone' => $phone,
            'email' => $email,
            'description' => $description,
            'logo_url' => $logo_url,
            'logo_base64' => $logo_base64,
            'is_active' => $is_active,
        ]);

        $log = $this->pdo->prepare('INSERT INTO activity_log (event_type, message) VALUES (?, ?)');
        $log->execute(['provider_created', 'Proveedor creado: ' . $name]);

        json_response(['success' => true, 'id' => $id]);
    }

    private function update(): void
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if (!$id) {
            json_response(['success' => false, 'message' => 'id is required'], 400);
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: [];

        $name = array_key_exists('name', $input) ? trim($input['name']) : null;
        $contact_name = array_key_exists('contact_name', $input) ? trim($input['contact_name']) : null;
        $phone = array_key_exists('phone', $input) ? trim($input['phone']) : null;
        $email = array_key_exists('email', $input) ? trim($input['email']) : null;
        $description = array_key_exists('description', $input) ? trim((string)$input['description']) : null;
        $logo_url = array_key_exists('logo_url', $input) ? trim((string)$input['logo_url']) : null;
        $logo_base64 = array_key_exists('logo_base64', $input) ? trim((string)$input['logo_base64']) : null;
        $is_active = isset($input['is_active']) ? ((int)$input['is_active'] ? 1 : 0) : null;

        if ($name === null && $contact_name === null && $phone === null && $email === null && $description === null && $logo_url === null && $logo_base64 === null && $is_active === null) {
            json_response(['success' => false, 'message' => 'no fields to update'], 400);
        }

        $model = new Provider($this->pdo);
        $model->update($id, [
            'name' => $name,
            'contact_name' => $contact_name,
            'phone' => $phone,
            'email' => $email,
            'description' => $description,
            'logo_url' => $logo_url,
            'logo_base64' => $logo_base64,
            'is_active' => $is_active,
        ]);

        $log = $this->pdo->prepare('INSERT INTO activity_log (event_type, message) VALUES (?, ?)');
        $log->execute(['provider_updated', 'Proveedor actualizado ID ' . $id]);

        json_response(['success' => true]);
    }

    private function destroy(): void
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if (!$id) {
            json_response(['success' => false, 'message' => 'id is required'], 400);
        }

        $log = $this->pdo->prepare('INSERT INTO activity_log (event_type, message) VALUES (?, ?)');
        $log->execute(['provider_deleted', 'Proveedor eliminado ID ' . $id]);

        $model = new Provider($this->pdo);
        $model->delete($id);

        json_response(['success' => true]);
    }
}
