<?php
// TODO: Configuración CORS para API
// - Whitelist de dominios permitidos
// - Headers CORS apropiados
// - Manejo de requests OPTIONS (preflight)
// - Configuración para desarrollo y producción

function setupCORS(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

    // Orígenes permitidos para desarrollo
    $allowedOrigins = [
        'http://localhost:5173',
        'http://127.0.0.1:5173',
        'http://localhost:3000',
        'http://127.0.0.1:3000',
    ];

    // Permitir origen si está en la lista
    if (in_array($origin, $allowedOrigins)) {
        header("Access-Control-Allow-Origin: $origin");
    } else {
        // En desarrollo local, permitir cualquier origen como fallback
        // (esto es útil para pruebas con diferentes puertos)
        header("Access-Control-Allow-Origin: *");
    }

    // Headers requeridos
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

    // Manejar preflight requests (OPTIONS)
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit();
    }
}
