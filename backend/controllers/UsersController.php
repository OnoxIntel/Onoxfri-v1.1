<?php

require_once __DIR__ . '/../api/config.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Role.php';
require_once __DIR__ . '/../models/Empresa.php';

class UsersController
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
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS users (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                email VARCHAR(190) NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                nombre VARCHAR(190) NOT NULL,
                apellido VARCHAR(190) DEFAULT NULL,
                nombre_usuario VARCHAR(190) NOT NULL,
                role_id INT UNSIGNED NOT NULL DEFAULT 3,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                empresa_id BIGINT UNSIGNED DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_users_email (email),
                UNIQUE KEY uq_users_nombre_usuario (nombre_usuario)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        } catch (Throwable $e) {
            // Ignorar error si la tabla ya existe
        }
    }

    private function index(): void
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : null;
        if ($id) {
            $stmt = $this->pdo->prepare('SELECT id, email, nombre_empresa, nombre, apellido, nombre_usuario, direccion, telefono, telefono_secundario, role_id, is_active, empresa_id, descripcion_usuario, descripcion_empresa FROM users WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            json_response(['success' => true, 'data' => $row]);
        } else {
            $stmt = $this->pdo->query('SELECT id, email, nombre_empresa, nombre, apellido, nombre_usuario, direccion, telefono, telefono_secundario, role_id, is_active, empresa_id, descripcion_usuario, descripcion_empresa FROM users ORDER BY id DESC');
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            json_response(['success' => true, 'data' => $rows]);
        }
    }

    private function store(): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?: [];

        $nombre_empresa = trim($input['nombre_empresa'] ?? '');
        $nombre = trim($input['nombre'] ?? '');
        $apellido = trim($input['apellido'] ?? '');
        $email = trim($input['email'] ?? '');
        $nombre_usuario = trim($input['nombre_usuario'] ?? '');
        $password = (string)($input['password'] ?? '');
        $role_id = (int)($input['role_id'] ?? 0);
        $empresa_id = isset($input['empresa_id']) ? (int)$input['empresa_id'] : null;
        $direccion = trim($input['direccion'] ?? '');
        $telefono = trim($input['telefono'] ?? '');
        $telefono_secundario = trim($input['telefono_secundario'] ?? '');
        $descripcion_usuario = trim($input['descripcion_usuario'] ?? '');
        $descripcion_empresa = trim($input['descripcion_empresa'] ?? '');
        $is_active = isset($input['is_active']) ? (int)(!!$input['is_active']) : 1;

        if ($email === '' || $password === '' || $nombre === '' || $apellido === '' || $nombre_usuario === '' || !$role_id) {
            json_response(['success' => false, 'message' => 'Campos requeridos incompletos'], 400);
        }

        // Flujo tipo register: transacción, validaciones, creación de empresa opcional
        $this->pdo->beginTransaction();

        // 1) Email / usuario únicos
        $stmt = $this->pdo->prepare('SELECT id FROM users WHERE email = ? OR nombre_usuario = ? LIMIT 1');
        $stmt->execute([$email, $nombre_usuario]);
        if ($stmt->fetch()) {
            $this->pdo->rollBack();
            json_response(['success' => false, 'message' => 'Email o nombre de usuario ya existe'], 409);
        }

        // 2) Validar rol usando modelo Role
        $roleModel = new Role($this->pdo);
        $role = $roleModel->find($role_id);
        if (!$role) {
            $this->pdo->rollBack();
            json_response(['success' => false, 'message' => 'Rol inválido'], 400);
        }

        // 3) Resolver empresa y vínculo empresa_roles
        if (!$empresa_id && $nombre_empresa !== '') {
            // Crear una nueva empresa usando el modelo Empresa
            $empresaModel = new Empresa($this->pdo);

            // Detectar si la columna fecha_creacion existe para compatibilidad hacia atrás
            $colStmtFecha = $this->pdo->prepare('SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
            $colStmtFecha->execute(['empresas', 'fecha_creacion']);
            $hasFechaCreacion = (bool)$colStmtFecha->fetchColumn();

            $empresa_id = $empresaModel->create([
                'nombre_empresa' => $nombre_empresa,
                'descripcion' => null,
                'usar_fecha_creacion' => $hasFechaCreacion,
            ]);
        }

        // Si seguimos sin empresa_id (no se envió nombre_empresa), usar la empresa demo por defecto (id = 1)
        if (!$empresa_id) {
            $empresa_id = 1;
        }

        // Crear vínculo en empresa_roles (si la tabla existe) para la combinación empresa/rol actual
        $tableStmt = $this->pdo->prepare('SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        $tableStmt->execute(['empresa_roles']);
        $hasEmpresaRolesTable = (bool)$tableStmt->fetchColumn();

        if ($hasEmpresaRolesTable && $empresa_id && $role_id) {
            $stmt = $this->pdo->prepare('INSERT IGNORE INTO empresa_roles (empresa_id, role_id) VALUES (?, ?)');
            $stmt->execute([$empresa_id, $role_id]);
        }

        // 4) Crear usuario en tabla users con password_hash y campos adicionales
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (
                email,
                nombre_empresa,
                nombre,
                apellido,
                nombre_usuario,
                direccion,
                telefono,
                telefono_secundario,
                empresa_id,
                role_id,
                password_hash,
                descripcion_usuario,
                descripcion_empresa,
                is_active
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $email,
            $nombre_empresa,
            $nombre,
            $apellido,
            $nombre_usuario,
            $direccion,
            $telefono,
            $telefono_secundario,
            $empresa_id,
            $role_id,
            $hash,
            $descripcion_usuario,
            $descripcion_empresa,
            $is_active,
        ]);

        $id = (int)$this->pdo->lastInsertId();

        $this->pdo->commit();

        json_response(['success' => true, 'id' => $id], 201);
    }

    private function update(): void
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if (!$id) {
            json_response(['success' => false, 'message' => 'id is required'], 400);
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $email = trim($input['email'] ?? '');
        $password = $input['password'] ?? null;
        $nombre_empresa = trim($input['nombre_empresa'] ?? '');
        $nombre = trim($input['nombre'] ?? '');
        $apellido = trim($input['apellido'] ?? '');
        $nombre_usuario = trim($input['nombre_usuario'] ?? '');
        $role_id = (int)($input['role_id'] ?? 0);
        $is_active = isset($input['is_active']) ? (int)(!!$input['is_active']) : 1;
        $empresa_id = array_key_exists('empresa_id', $input) ? (int)$input['empresa_id'] : null;
        $direccion = trim($input['direccion'] ?? '');
        $telefono = trim($input['telefono'] ?? '');
        $telefono_secundario = trim($input['telefono_secundario'] ?? '');
        $descripcion_usuario = trim($input['descripcion_usuario'] ?? '');
        $descripcion_empresa = trim($input['descripcion_empresa'] ?? '');

        if ($email === '' || $nombre === '' || $apellido === '' || $nombre_usuario === '' || !$role_id) {
            json_response(['success' => false, 'message' => 'Campos requeridos incompletos'], 400);
        }

        // Validar duplicados
        $stmt = $this->pdo->prepare('SELECT id FROM users WHERE (email = ? OR nombre_usuario = ?) AND id <> ? LIMIT 1');
        $stmt->execute([$email, $nombre_usuario, $id]);
        if ($stmt->fetch()) {
            json_response(['success' => false, 'message' => 'Email o nombre de usuario ya existe'], 409);
        }

        if ($password) {
            $hash = password_hash((string)$password, PASSWORD_BCRYPT);
            $stmt = $this->pdo->prepare('UPDATE users SET email=?, password_hash=?, nombre_empresa=?, nombre=?, apellido=?, nombre_usuario=?, direccion=?, telefono=?, telefono_secundario=?, role_id=?, is_active=?, empresa_id=?, descripcion_usuario=?, descripcion_empresa=? WHERE id=?');
            $stmt->execute([$email, $hash, $nombre_empresa, $nombre, $apellido, $nombre_usuario, $direccion, $telefono, $telefono_secundario, $role_id, $is_active, $empresa_id, $descripcion_usuario, $descripcion_empresa, $id]);
        } else {
            $stmt = $this->pdo->prepare('UPDATE users SET email=?, nombre_empresa=?, nombre=?, apellido=?, nombre_usuario=?, direccion=?, telefono=?, telefono_secundario=?, role_id=?, is_active=?, empresa_id=?, descripcion_usuario=?, descripcion_empresa=? WHERE id=?');
            $stmt->execute([$email, $nombre_empresa, $nombre, $apellido, $nombre_usuario, $direccion, $telefono, $telefono_secundario, $role_id, $is_active, $empresa_id, $descripcion_usuario, $descripcion_empresa, $id]);
        }

        json_response(['success' => true]);
    }

    private function destroy(): void
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if (!$id) {
            json_response(['success' => false, 'message' => 'id is required'], 400);
        }
        $stmt = $this->pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);
        json_response(['success' => true]);
    }
}