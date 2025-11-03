<?php
// backend/src/routes/auth.php

$root = realpath(__DIR__ . '/..');
$root = realpath($root . '/..');

$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// POST /api/auth/login
if ($method === 'POST' && $uri === '/api/auth/login') {
    header('Content-Type: application/json');

    $raw  = file_get_contents('php://input');
    $data = json_decode($raw, true);

    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';

    if (empty($email) || empty($password)) {
        http_response_code(400);
        echo json_encode([
            'code' => 'MISSING_CREDENTIALS',
            'message' => 'Email y contraseña son requeridos',
        ]);
        exit;
    }

    try {
        // Incluir configuración de base de datos
        require_once $root . '/src/config/database.php';
        $pdo = getDbConnection();

        // Debug: Contar usuarios
        $countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM users");
        $countStmt->execute();
        $totalUsers = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Buscar usuario por email
        $stmt = $pdo->prepare("SELECT id, email, password_hash, name FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password_hash'])) {
            // Login exitoso
            echo json_encode([
                'user' => [
                    'id' => $user['id'],
                    'email' => $user['email'],
                    'name' => $user['name'],
                ],
                'token' => 'token-falso-123'
            ]);
            exit;
        }

        // Credenciales inválidas - con debug
        http_response_code(401);
        echo json_encode([
            'code' => 'INVALID_CREDENTIALS',
            'message' => 'Email o contraseña incorrectos',
            'debug' => [
                'total_users' => $totalUsers,
                'email_searched' => $email,
                'user_found' => $user ? true : false,
                'password_length' => strlen($password)
            ]
        ]);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'code' => 'SERVER_ERROR',
            'message' => 'Error interno del servidor',
        ]);
        exit;
    }
}

// GET /api/auth/me
if ($method === 'GET' && $uri === '/api/auth/me') {
    header('Content-Type: application/json');
    echo json_encode([
        'user' => [
            'id' => 1,
            'email' => 'demo@ejemplo.com',
            'name' => 'Demo User',
        ]
    ]);
    exit;
}

// POST /api/auth/logout
if ($method === 'POST' && $uri === '/api/auth/logout') {
    header('Content-Type: application/json');
    http_response_code(204);
    exit;
}
