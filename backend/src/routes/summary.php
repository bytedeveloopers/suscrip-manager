<?php

// Cargar configuración de autenticación
require_once __DIR__ . '/../config/auth.php';

// Obtener método HTTP y URI path primero
$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Solo procesar rutas que sean exactamente /api/summary
if ($uri !== '/api/summary') {
    return; // No es nuestra ruta, continuar con otros archivos
}

// Verificar autenticación para summary
requireBearerAuth();

// Cargar controlador solo si es nuestra ruta
require_once __DIR__ . '/../controllers/SummaryController.php';

$controller = new SummaryController();

switch ($method) {
    case 'GET':
        $controller->getSummary();
        exit;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
        exit;
}
