<?php

class Response
{

    public static function json(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    public static function success(array $data = [], int $code = 200): void
    {
        self::json($data, $code);
    }

    public static function error(string $message, string $code = 'GENERIC_ERROR', int $httpCode = 400): void
    {
        self::json([
            'error' => $message,
            'code' => $code
        ], $httpCode);
    }

    public static function unauthorized(string $code = 'NOT_AUTHENTICATED'): void
    {
        self::error('No autenticado', $code, 401);
    }

    public static function invalidCredentials(): void
    {
        self::error('Credenciales inválidas', 'INVALID_CREDENTIALS', 401);
    }

    public static function noContent(): void
    {
        http_response_code(204);
        exit;
    }
}
