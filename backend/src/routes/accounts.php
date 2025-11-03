<?php

// Cargar configuración de autenticación
require_once __DIR__ . '/../config/auth.php';

// Obtener método HTTP y URI path primero
$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Solo procesar rutas que empiecen con /api/accounts
if (strpos($uri, '/api/accounts') !== 0) {
    return; // No es nuestra ruta, continuar con otros archivos
}

// Verificar autenticación para todas las rutas de cuentas
requireBearerAuth();

// Cargar controlador solo si es nuestra ruta
require_once __DIR__ . '/../controllers/AccountsController.php';

// Crear instancia del controlador
$controller = new AccountsController();

// Eliminar el prefijo '/api/accounts' del path
$pathInfo = str_replace('/api/accounts', '', $uri);

// Limpiar path y dividir en segmentos
$path = trim($pathInfo, '/');
$segments = $path ? explode('/', $path) : [];

// Router principal
switch ($method) {
    case 'GET':
        if (empty($segments)) {
            // GET /api/accounts - Listar cuentas
            $controller->getAll();
        } else {
            // GET /api/accounts/{id} - Obtener cuenta por ID
            $id = (int)$segments[0];
            if ($id > 0) {
                $controller->getById($id);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'ID inválido']);
            }
        }
        break;

    case 'POST':
        if (empty($segments)) {
            // POST /api/accounts - Crear nueva cuenta
            $controller->create();
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Ruta no encontrada']);
        }
        break;

    case 'PATCH':
        if (!empty($segments)) {
            // PATCH /api/accounts/{id} - Actualizar cuenta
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
        if (!empty($segments)) {
            // DELETE /api/accounts/{id} - Eliminar cuenta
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

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        break;
}
