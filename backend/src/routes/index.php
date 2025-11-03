<?php
// backend/src/routes/index.php

// 1. calcular raíz del proyecto
$root = realpath(__DIR__ . '/..');    // -> backend/src
$root = realpath($root . '/..');      // -> backend

// 2. cargar config y helpers con ruta absoluta
$configFile = $root . '/src/config/env.php';
$corsFile   = $root . '/src/config/cors.php';

if (!file_exists($configFile)) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Config file not found',
        'expected' => $configFile
    ]);
    exit;
}

require_once $configFile;

if (file_exists($corsFile)) {
    require_once $corsFile;
}

// 3. leer request actual
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// 4. incluir TODAS las rutas específicas
// (si alguna de estas no existe, quítala o comenta la línea)
$routesPath = __DIR__;

require_once $routesPath . '/auth.php';
require_once $routesPath . '/accounts.php';
require_once $routesPath . '/clients.php';
require_once $routesPath . '/payments.php';
require_once $routesPath . '/reports.php';
require_once $routesPath . '/summary.php';
require_once $routesPath . '/admin.php';

// Test simple antes de push completo
require_once $root . '/test-push.php';

require_once $routesPath . '/push.php';
require_once $routesPath . '/email.php';

// 5. si ninguna ruta respondió:
http_response_code(404);
echo json_encode([
    'error' => 'Ruta no encontrada en router principal',
    'uri'   => $uri,
    'method' => $method
]);
exit;
