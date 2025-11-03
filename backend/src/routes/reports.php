<?php

// Cargar configuración de autenticación
require_once __DIR__ . '/../config/auth.php';

// Obtener método HTTP y URI path primero
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Solo procesar rutas que empiecen con /api/reports
if (strpos($path, '/api/reports') !== 0) {
    return; // No es nuestra ruta, continuar con otros archivos
}

// Verificar autenticación para todas las rutas de reportes
requireBearerAuth();

// Cargar controlador solo si es nuestra ruta
require_once __DIR__ . '/../controllers/ReportsController.php';

$controller = new ReportsController();

// GET /api/reports/ingresos - Obtener reportes de ingresos
if ($method === 'GET' && preg_match('/\/api\/reports\/ingresos$/', $path)) {
    $controller->getIngresos();
    exit;
}

// GET /api/reports/export.csv - Exportar a CSV
if ($method === 'GET' && preg_match('/\/api\/reports\/export\.csv$/', $path)) {
    $controller->exportCsv();
    exit;
}

// Ruta no encontrada
http_response_code(404);
echo json_encode(['error' => 'Ruta no encontrada']);
exit;
