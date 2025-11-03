<?php
// backend/src/routes/email.php

require_once __DIR__ . '/../services/EmailService.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// Ruta base para emails
$baseRoute = '/api/email';

if (strpos($uri, $baseRoute) !== 0) {
    return; // No es una ruta de email, continuar
}

// Middleware de autenticación
$authResult = AuthMiddleware::authenticate();
if (!$authResult['success']) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado', 'details' => $authResult['error']]);
    exit;
}

$user = $authResult['user'];
$emailService = new EmailService();

try {
    // POST /api/email/test-daily - Probar email diario
    if ($method === 'POST' && $uri === $baseRoute . '/test-daily') {

        // Datos de prueba para el resumen
        $testSummaryData = [
            'cobros_hoy' => [
                [
                    'cliente_id' => 1,
                    'cliente_nombre' => 'Juan Pérez',
                    'apps' => 'Netflix, Spotify',
                    'monto_total' => 150.00,
                    'telefono' => '5551-2345'
                ],
                [
                    'cliente_id' => 2,
                    'cliente_nombre' => 'María García',
                    'apps' => 'Disney+',
                    'monto_total' => 75.50,
                    'telefono' => '5551-6789'
                ]
            ],
            'cuentas_hoy' => [
                [
                    'id' => 1,
                    'nombre_cuenta' => 'Hosting Servidor',
                    'monto_cuenta' => 250.00,
                    'fecha_vencimiento' => date('Y-m-d'),
                    'descripcion' => 'Pago mensual hosting'
                ],
                [
                    'id' => 2,
                    'nombre_cuenta' => 'Licencia Software',
                    'monto_cuenta' => 180.00,
                    'fecha_vencimiento' => date('Y-m-d'),
                    'descripcion' => 'Renovación anual'
                ]
            ]
        ];

        $result = $emailService->sendDailySummaryEmail($user['id'], $testSummaryData);

        if ($result) {
            echo json_encode([
                'success' => true,
                'message' => 'Email de prueba enviado exitosamente',
                'sent_to' => $user['email']
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'Error al enviar email de prueba'
            ]);
        }
        exit;
    }

    // POST /api/email/send-daily - Enviar resumen diario actual
    if ($method === 'POST' && $uri === $baseRoute . '/send-daily') {

        require_once __DIR__ . '/../services/DailyJob.php';

        $dailyJob = new DailyJob();
        $today = new DateTimeImmutable();

        // Obtener datos reales del resumen
        $summaryData = $dailyJob->getDailySummaryData($user['id'], $today);

        // Agregar cuentas por pagar
        $summaryData['cuentas_hoy'] = $dailyJob->getCuentasPorPagarHoy($user['id'], $today);

        $result = $emailService->sendDailySummaryEmail($user['id'], $summaryData);

        if ($result) {
            echo json_encode([
                'success' => true,
                'message' => 'Resumen diario enviado exitosamente',
                'sent_to' => $user['email'],
                'data_summary' => [
                    'cobros_count' => count($summaryData['cobros_hoy'] ?? []),
                    'cuentas_count' => count($summaryData['cuentas_hoy'] ?? [])
                ]
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'Error al enviar resumen diario'
            ]);
        }
        exit;
    }

    // GET /api/email/config - Verificar configuración SMTP
    if ($method === 'GET' && $uri === $baseRoute . '/config') {

        echo json_encode([
            'success' => true,
            'config' => [
                'smtp_host' => $_ENV['SMTP_HOST'] ?? 'No configurado',
                'smtp_user' => $_ENV['SMTP_USER'] ?? 'No configurado',
                'smtp_from' => $_ENV['SMTP_FROM'] ?? 'No configurado',
                'smtp_from_name' => $_ENV['SMTP_FROM_NAME'] ?? 'Sistema de Suscripciones',
                'user_email' => $user['email'] ?? 'No disponible'
            ]
        ]);
        exit;
    }
} catch (Exception $e) {
    error_log("Error en routes/email.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error interno del servidor',
        'details' => $e->getMessage()
    ]);
    exit;
}

// Si llegamos aquí, la ruta no existe
http_response_code(404);
echo json_encode(['error' => 'Ruta de email no encontrada']);
exit;
