<?php
// backend/src/config/auth.php
// Funciones de autenticación reutilizables

/**
 * Verifica si la request tiene un token Bearer válido
 * @return bool
 */
function checkAuth(): bool
{
    // Leer header Authorization
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

    // También intentar obtenerlo de apache_request_headers() si existe
    if (empty($authHeader) && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        $authHeader = $headers['Authorization'] ?? '';
    }

    // Verificar formato Bearer
    if (strpos($authHeader, 'Bearer ') === 0) {
        $token = substr($authHeader, 7);

        // En desarrollo aceptamos el token fijo que devuelve /api/auth/login
        if ($token === 'token-falso-123') {
            return true;
        }
    }

    return false;
}

/**
 * Requiere autenticación Bearer válida o termina con 401
 * También establece la sesión para compatibilidad con los controladores existentes
 * @return void
 */
function requireBearerAuth(): void
{
    if (!checkAuth()) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode([
            'code' => 'UNAUTHORIZED',
            'message' => 'No autorizado'
        ]);
        exit;
    }

    // Si llegamos aquí, el token es válido
    // Establecer sesión para compatibilidad con controladores existentes
    if (session_status() === PHP_SESSION_NONE) {
        // Cargar funciones de sesión si no están disponibles
        if (!function_exists('startSecureSession')) {
            require_once __DIR__ . '/session.php';
        }
        startSecureSession();
    }

    // Establecer datos de sesión basados en el usuario autenticado
    $user = getCurrentUser();
    $_SESSION['owner_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];
}

/**
 * Obtiene información del usuario autenticado (mock para desarrollo)
 * @return array
 */
function getCurrentUser(): array
{
    // Solo llamar después de checkAuth() o requireAuth()
    return [
        'id' => 1,
        'email' => 'demo@ejemplo.com',
        'name' => 'Demo User'
    ];
}
