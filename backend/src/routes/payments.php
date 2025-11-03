<?php

// Cargar configuración de autenticación
require_once __DIR__ . '/../config/auth.php';

// Obtener método HTTP y URI path primero
$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Solo procesar rutas que empiecen con /api/payments
if (strpos($uri, '/api/payments') !== 0) {
    return; // No es nuestra ruta, continuar con otros archivos
}

// Verificar autenticación para todas las rutas de pagos
requireBearerAuth();

// Router principal - VERSION ESTÁTICA (sin base de datos)
switch ($method) {
    case 'GET':
        if ($uri === '/api/payments') {
            // GET /api/payments - Devolver datos estáticos de prueba
            header('Content-Type: application/json');

            // Leer query params
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;

            // Datos de prueba para pagos
            $mockPayments = [
                [
                    'id' => 1,
                    'client_id' => 1,
                    'client_name' => 'Juan Pérez',
                    'amount' => 150.00,
                    'status' => 'paid',
                    'payment_method' => 'transfer',
                    'date' => '2025-10-30',
                    'description' => 'Pago Netflix - Octubre 2025'
                ],
                [
                    'id' => 2,
                    'client_id' => 2,
                    'client_name' => 'María García',
                    'amount' => 99.50,
                    'status' => 'pending',
                    'payment_method' => 'cash',
                    'date' => '2025-10-29',
                    'description' => 'Pago Spotify - Octubre 2025'
                ],
                [
                    'id' => 3,
                    'client_id' => 3,
                    'client_name' => 'Carlos López',
                    'amount' => 200.00,
                    'status' => 'overdue',
                    'payment_method' => 'transfer',
                    'date' => '2025-10-25',
                    'description' => 'Pago Disney+ - Octubre 2025'
                ]
            ];

            echo json_encode([
                'payments' => $mockPayments,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => count($mockPayments),
                    'pages' => 1
                ]
            ]);
            exit;
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Ruta no encontrada']);
            exit;
        }
        break;

    case 'POST':
        if ($uri === '/api/payments') {
            // POST /api/payments - Simular creación de pago
            header('Content-Type: application/json');

            echo json_encode([
                'message' => 'Pago creado exitosamente',
                'payment' => [
                    'id' => 4,
                    'client_id' => 1,
                    'amount' => 150.00,
                    'status' => 'pending',
                    'date' => date('Y-m-d')
                ]
            ]);
            exit;
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Ruta no encontrada']);
            exit;
        }
        break;

    case 'OPTIONS':
        // Manejar preflight CORS
        http_response_code(204);
        exit;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        exit;
}
