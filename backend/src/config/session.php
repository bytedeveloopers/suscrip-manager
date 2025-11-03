<?php
// TODO: Configuración de sesiones PHP
// - Configuración segura de sesiones
// - Regenerar ID de sesión periódicamente
// - Configurar duración y cookies seguras
// - Funciones helper para manejo de sesión

function startSecureSession(): void
{
    // Solo configurar si la sesión no está ya iniciada
    if (session_status() === PHP_SESSION_NONE) {
        // Configurar parámetros de cookie ANTES de session_start()
        session_set_cookie_params([
            'lifetime' => 0,        // Sesión del navegador
            'path' => '/',          // Disponible en todo el sitio
            'domain' => null,       // Dominio actual
            'secure' => false,      // false para localhost
            'httponly' => true,     // Solo accesible vía HTTP (no JS)
            'samesite' => 'Lax'     // CSRF protection
        ]);

        session_name('SUSCRIP_SESSION');
        session_start();
    }
}

// Funciones helper para manejar sesión según contrato
function isAuthenticated(): bool
{
    return isset($_SESSION['owner_id']) && !empty($_SESSION['owner_id']);
}

function getCurrentUserId(): ?int
{
    return $_SESSION['owner_id'] ?? null;
}

function getCurrentUserEmail(): ?string
{
    return $_SESSION['user_email'] ?? null;
}

function setUserSession(array $user): void
{
    // Establecer owner_id en sesión según contrato
    $_SESSION['owner_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];

    // Regenerar ID de sesión por seguridad
    session_regenerate_id(true);
}

function destroyUserSession(): void
{
    // Destruir sesión completamente según contrato
    session_unset();
    session_destroy();
}

function requireAuth(): array
{
    // Verificar autenticación y devolver user data
    if (!isAuthenticated()) {
        require_once __DIR__ . '/../utils/Response.php';
        Response::unauthorized('UNAUTHORIZED', 'No autenticado');
    }

    return [
        'id' => getCurrentUserId(),
        'email' => getCurrentUserEmail()
    ];
}
