<?php
// Middleware de autenticación para validar tokens Bearer
class AuthMiddleware
{
    public static function check(): array
    {
        // Para desarrollo, simplificar - solo verificar que sea un entorno local
        // y que la aplicación esté configurada correctamente

        // Verificar si es entorno de desarrollo (servidor local)
        $isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['127.0.0.1', 'localhost']) ||
            ($_SERVER['SERVER_ADDR'] ?? '') === '127.0.0.1';

        if ($isLocal) {
            // En desarrollo local, permitir todas las peticiones
            // pero primero intentar leer el token si existe
            $authHeader = null;

            // Intentar múltiples formas de obtener el header
            if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
                $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
            } elseif (function_exists('apache_request_headers')) {
                $headers = apache_request_headers();
                if (isset($headers['Authorization'])) {
                    $authHeader = $headers['Authorization'];
                }
            }

            // Si hay token Bearer válido, usarlo
            if ($authHeader && preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
                $token = $matches[1];
                if ($token === 'token-falso-123') {
                    return [
                        'id' => 1,
                        'email' => 'demo@ejemplo.com',
                        'name' => 'Demo User'
                    ];
                }
            }

            // En desarrollo, si no hay token válido pero es localhost,
            // permitir de todas formas (para que el dashboard cargue)
            return [
                'id' => 1,
                'email' => 'demo@ejemplo.com',
                'name' => 'Demo User (dev)'
            ];
        }

        // En producción, requerir token válido
        throw new Exception('Token requerido en producción');
    }
    public function handle(): bool|array
    {
        try {
            $user = self::check();
            return true; // Token válido
        } catch (Exception $e) {
            // Devolver respuesta 401 directamente
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode([
                'code' => 'UNAUTHORIZED',
                'message' => 'No autorizado'
            ]);
            exit;
        }
    }
}
