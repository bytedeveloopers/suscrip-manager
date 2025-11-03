<?php

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../controllers/SubscriptionsController.php';

// Configurar CORS y sesión
setupCORS();
startSecureSession();

// Verificar autenticación
$authMiddleware = new AuthMiddleware();
if (!$authMiddleware->handle()) {
    http_response_code(401);
    echo json_encode(['error' => 'No autenticado']);
    exit;
}

// Crear instancia del controlador
$controller = new SubscriptionsController();

// Obtener método HTTP y URI path
$method = $_SERVER['REQUEST_METHOD'];
$pathInfo = $_SERVER['PATH_INFO'] ?? '/';

// Eliminar el prefijo '/api/subscriptions' del path
$pathInfo = str_replace('/api/subscriptions', '', $pathInfo);

// Limpiar path y dividir en segmentos
$path = trim($pathInfo, '/');
$segments = $path ? explode('/', $path) : [];

// Router principal
switch ($method) {
    case 'POST':
        if (empty($segments)) {
            // POST /api/subscriptions - Crear nueva suscripción
            $controller->create();
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Ruta no encontrada']);
        }
        break;

    case 'PATCH':
        if (count($segments) == 1) {
            // PATCH /api/subscriptions/{id} - Actualizar suscripción
            $id = (int)$segments[0];
            if ($id > 0) {
                $controller->update($id);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'ID inválido']);
            }
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Ruta no encontrada']);
        }
        break;

    case 'DELETE':
        if (count($segments) == 1) {
            // DELETE /api/subscriptions/{id} - Eliminar suscripción
            $id = (int)$segments[0];
            if ($id > 0) {
                $controller->delete($id);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'ID inválido']);
            }
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Ruta no encontrada']);
        }
        break;

    case 'OPTIONS':
        // Manejar preflight CORS
        http_response_code(204);
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
}
