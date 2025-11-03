<?php

// Cargar configuración de autenticación
require_once __DIR__ . '/../config/auth.php';

// Obtener método HTTP y URI path primero
$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Solo procesar rutas que empiecen con /api/clients
if (strpos($uri, '/api/clients') !== 0) {
    return; // No es nuestra ruta, continuar con otros archivos
}

// Verificar autenticación para todas las rutas de clientes
requireBearerAuth();

// Cargar controladores solo si es nuestra ruta
require_once __DIR__ . '/../controllers/ClientsController.php';
require_once __DIR__ . '/../controllers/SubscriptionsController.php';

// Crear instancias de controladores
$clientsController = new ClientsController();
$subscriptionsController = new SubscriptionsController();

// Eliminar el prefijo '/api/clients' del path
$pathInfo = str_replace('/api/clients', '', $uri);

// Limpiar path y dividir en segmentos
$path = trim($pathInfo, '/');
$segments = $path ? explode('/', $path) : [];

// Router principal
switch ($method) {
    case 'GET':
        if (empty($segments)) {
            // GET /api/clients - Listar clientes
            $clientsController->getAll();
        } elseif (count($segments) == 1) {
            // GET /api/clients/{id} - Obtener cliente por ID
            $id = (int)$segments[0];
            if ($id > 0) {
                $clientsController->getById($id);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'ID inválido']);
            }
        } elseif (count($segments) == 2 && $segments[1] === 'subscriptions') {
            // GET /api/clients/{id}/subscriptions - Obtener suscripciones del cliente
            $clientId = (int)$segments[0];
            if ($clientId > 0) {
                $subscriptionsController->getByClientId($clientId);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'ID de cliente inválido']);
            }
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Ruta no encontrada']);
        }
        break;

    case 'POST':
        if (empty($segments)) {
            // POST /api/clients - Crear nuevo cliente
            $clientsController->create();
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Ruta no encontrada']);
        }
        break;

    case 'PATCH':
        if (count($segments) == 1) {
            // PATCH /api/clients/{id} - Actualizar cliente
            $id = (int)$segments[0];
            if ($id > 0) {
                $clientsController->update($id);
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
            // DELETE /api/clients/{id} - Eliminar cliente
            $id = (int)$segments[0];
            if ($id > 0) {
                $clientsController->delete($id);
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
