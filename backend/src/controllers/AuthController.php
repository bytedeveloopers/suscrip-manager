<?php

require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';

class AuthController
{
    private $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../config/database.php';
        $this->pdo = getDbConnection();
    }

    public function login(): void
    {
        // Validar input del request según contrato
        $data = json_decode(file_get_contents('php://input'), true);

        if (!$data || !isset($data['email']) || !isset($data['password'])) {
            Response::error('Email y contraseña requeridos', 'MISSING_FIELDS', 400);
        }

        $email = trim($data['email']);
        $password = $data['password'];

        // Buscar usuario en base de datos
        $stmt = $this->pdo->prepare('SELECT id, email, password_hash FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verificar credenciales
        if (!$user || !password_verify($password, $user['password_hash'])) {
            Response::error('Email o contraseña incorrectos', 'INVALID_CREDENTIALS', 401);
        }

        // Actualizar último login
        $updateStmt = $this->pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
        $updateStmt->execute([$user['id']]);

        // Establecer sesión con owner_id según contrato
        setUserSession([
            'id' => $user['id'],
            'email' => $user['email']
        ]);

        // Responder según contrato
        Response::success([
            'user' => [
                'id' => $user['id'],
                'email' => $user['email']
            ]
        ]);
    }

    public function me(): void
    {
        // GET /api/auth/me - Devolver usuario actual según contrato
        if (!isAuthenticated()) {
            Response::error('No autenticado', 'UNAUTHORIZED', 401);
        }

        $user = [
            'id' => getCurrentUserId(),
            'email' => getCurrentUserEmail()
        ];

        Response::success(['user' => $user]);
    }

    public function logout(): void
    {
        // POST /api/auth/logout - Destruir sesión según contrato
        destroyUserSession();

        // Responder con 204 No Content según contrato
        http_response_code(204);
        exit();
    }
}
