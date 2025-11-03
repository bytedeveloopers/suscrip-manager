<?php

require_once __DIR__ . '/../controllers/AdminController.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

$controller = new AdminController();

// Verificar autenticación
try {
    AuthMiddleware::check();
} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(['error' => 'No autenticado']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// POST /api/admin/run-daily - Ejecutar job diario manual
if ($method === 'POST' && preg_match('/\/api\/admin\/run-daily$/', $path)) {
    $controller->runDaily();
    exit;
}

// Ruta no encontrada
http_response_code(404);
echo json_encode(['error' => 'Ruta no encontrada']);
exit;
