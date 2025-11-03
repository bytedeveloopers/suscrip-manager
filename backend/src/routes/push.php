<?php

error_log("🚀 Push routes file loaded - URI: " . $_SERVER['REQUEST_URI'] . " - Method: " . $_SERVER['REQUEST_METHOD']);

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../controllers/PushController.php';

// Configurar CORS y sesión
setupCORS();
startSecureSession();

// Verificar autenticación
$authMiddleware = new AuthMiddleware();
$user = AuthMiddleware::check();

error_log("🔐 Push route auth check - User: " . ($user ? json_encode(['id' => $user['id'], 'email' => $user['email']]) : 'null'));

if (!$user) {
    error_log("❌ Push route - No autenticado");
    http_response_code(401);
    echo json_encode(['error' => 'No autenticado']);
    exit;
}

// Crear instancia del controlador
$controller = new PushController();

// Obtener método HTTP y URI path
$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

error_log("📍 Push routes - URI: $uri, Method: $method");

// Verificar si es una ruta push
if (strpos($uri, '/api/push') !== 0) {
    error_log("❌ Not a push route, skipping...");
    return; // No es una ruta push, continuar con otros archivos
}

// Eliminar el prefijo '/api/push' del path
$pathInfo = str_replace('/api/push', '', $uri);

// Limpiar path y dividir en segmentos
$path = trim($pathInfo, '/');
$segments = $path ? explode('/', $path) : [];

// Router principal
switch ($method) {
    case 'POST':
        if (empty($segments)) {
            // POST /api/push - Endpoint no válido
            http_response_code(404);
            echo json_encode(['error' => 'Endpoint no encontrado']);
        } elseif ($segments[0] === 'subscribe') {
            // POST /api/push/subscribe - Suscribirse a notificaciones
            error_log("📨 Routing to subscribe for user " . $user['id']);
            $controller->subscribe($user['id']);
        } elseif ($segments[0] === 'unsubscribe') {
            // POST /api/push/unsubscribe - Desuscribirse de notificaciones
            $controller->unsubscribe($user['id']);
        } elseif ($segments[0] === 'test') {
            // POST /api/push/test - Enviar notificación de prueba
            $controller->sendTest($user['id']);
        } elseif ($segments[0] === 'send') {
            // POST /api/push/send - Enviar notificación a usuario específico
            if (count($segments) > 1 && is_numeric($segments[1])) {
                $targetUserId = (int)$segments[1];
                $controller->sendToUser($targetUserId);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'ID de usuario requerido']);
            }
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Endpoint no encontrado']);
        }
        break;

    case 'GET':
        if (empty($segments)) {
            // GET /api/push - Obtener estado de suscripción
            $controller->getStatus($user['id']);
        } elseif ($segments[0] === 'subscriptions') {
            // GET /api/push/subscriptions - Listar suscripciones del usuario (admin)
            if ($user['role'] === 'admin') {
                $controller->listSubscriptions();
            } else {
                http_response_code(403);
                echo json_encode(['error' => 'Acceso denegado']);
            }
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Endpoint no encontrado']);
        }
        break;

    case 'DELETE':
        if (count($segments) == 1 && is_numeric($segments[0])) {
            // DELETE /api/push/{subscription_id} - Eliminar suscripción específica
            $subscriptionId = (int)$segments[0];
            if ($user['role'] === 'admin') {
                $controller->deleteSubscription($subscriptionId);
            } else {
                http_response_code(403);
                echo json_encode(['error' => 'Acceso denegado']);
            }
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Endpoint no encontrado']);
        }
        break;

    default:
        error_log("❌ Push routes - Método no permitido: $method");
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        break;
}

error_log("✅ Push routes completed successfully");
exit; // Terminar procesamiento aquí para rutas push
