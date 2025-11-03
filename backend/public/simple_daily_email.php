<?php
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

error_log("📧 SIMPLE_DAILY_EMAIL: Email simplificado - solo cobros y gastos del día");

// Verificar autenticación
$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? '';

if (!$authHeader || !str_contains($authHeader, 'token-MzpCcmVubmVyZ3JhbmFkb3NAZ21haWwuY29t')) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

try {
    require_once __DIR__ . '/../src/config/database.php';
    require_once __DIR__ . '/../src/config/smtp.php';

    $db = getDbConnection();
    $userEmail = 'Brennergranados@gmail.com';

    // Verificar usuario
    $userStmt = $db->prepare("SELECT email, name FROM users WHERE email = ?");
    $userStmt->execute([$userEmail]);
    $user = $userStmt->fetch();

    if (!$user) {
        echo json_encode(['success' => false, 'error' => 'Usuario no encontrado']);
        exit;
    }

    // 1. CLIENTES QUE DEBEN PAGAR HOY (incluyendo atrasados)
    $clientesStmt = $db->prepare("
        SELECT
            c.name as cliente_nombre,
            cs.monthly_price as monto,
            cs.next_payment_date as fecha_pago,
            CASE
                WHEN cs.next_payment_date < CURDATE() THEN DATEDIFF(CURDATE(), cs.next_payment_date)
                ELSE 0
            END as dias_atraso
        FROM cliente_suscripciones cs
        INNER JOIN clientes c ON cs.cliente_id = c.id
        INNER JOIN users u ON c.owner_id = u.id
        WHERE u.email = ?
        AND cs.is_active = 1
        AND cs.next_payment_date <= CURDATE()
        ORDER BY c.name ASC
    ");
    $clientesStmt->execute([$userEmail]);
    $clientes = $clientesStmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. CUENTAS QUE DEBES PAGAR HOY (incluyendo atrasadas)
    $cuentasStmt = $db->prepare("
        SELECT
            a.name as app_nombre,
            ac.correo,
            ac.costo_ciclo as monto,
            ac.proximo_pago as fecha_pago,
            CASE
                WHEN ac.proximo_pago < CURDATE() THEN DATEDIFF(CURDATE(), ac.proximo_pago)
                ELSE 0
            END as dias_atraso
        FROM app_cuentas ac
        INNER JOIN apps a ON ac.app_id = a.id
        INNER JOIN users u ON ac.owner_id = u.id
        WHERE u.email = ?
        AND ac.estado = 'activa'
        AND ac.proximo_pago <= CURDATE()
        ORDER BY a.name ASC
    ");
    $cuentasStmt->execute([$userEmail]);
    $cuentas = $cuentasStmt->fetchAll(PDO::FETCH_ASSOC);

    // Calcular totales
    $totalClientes = array_sum(array_column($clientes, 'monto'));
    $totalCuentas = array_sum(array_column($cuentas, 'monto'));

    error_log("📧 Clientes a cobrar: " . count($clientes) . " - Total: Q$totalClientes");
    error_log("📧 Cuentas a pagar: " . count($cuentas) . " - Total: Q$totalCuentas");

    // Generar HTML simplificado
    $html = generateSimpleEmailHTML($user, $clientes, $cuentas, $totalClientes, $totalCuentas);

    // Enviar email
    $mail = getMailer();
    $mail->addAddress($userEmail, $user['name']);
    $mail->isHTML(true);

    $subject = '💰 Cobros del día ' . date('d/m/Y');
    if (count($clientes) > 0) {
        $subject .= ' - ' . count($clientes) . ' cliente' . (count($clientes) > 1 ? 's' : '') . ' (Q' . number_format($totalClientes, 0) . ')';
    }
    if (count($cuentas) > 0) {
        $subject .= ' | Pagar: Q' . number_format($totalCuentas, 0);
    }

    $mail->Subject = $subject;
    $mail->Body = $html;
    $mail->AltBody = 'Resumen simple de cobros y pagos del día';

    $result = $mail->send();

    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => '¡Email simple enviado!',
            'clientes_count' => count($clientes),
            'cuentas_count' => count($cuentas),
            'total_a_cobrar' => $totalClientes,
            'total_a_pagar' => $totalCuentas,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'No se pudo enviar el email']);
    }
} catch (Exception $e) {
    error_log("📧 SIMPLE_DAILY_EMAIL ERROR: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Error: ' . $e->getMessage()
    ]);
}

function generateSimpleEmailHTML($user, $clientes, $cuentas, $totalClientes, $totalCuentas)
{
    $todayDate = date('d/m/Y');
    $userName = $user['name'];

    return '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 20px; background-color: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .header { background: #2563eb; color: white; padding: 20px; text-align: center; }
        .header h1 { margin: 0; font-size: 24px; }
        .content { padding: 30px; }
        .section { margin-bottom: 30px; }
        .section h2 { color: #1e293b; font-size: 18px; margin-bottom: 15px; border-bottom: 2px solid #e2e8f0; padding-bottom: 5px; }
        .cliente-item, .cuenta-item { display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #f1f5f9; }
        .cliente-item:last-child, .cuenta-item:last-child { border-bottom: none; }
        .nombre { font-weight: bold; color: #1e293b; }
        .detalle { color: #64748b; font-size: 14px; }
        .monto { font-weight: bold; color: #059669; font-size: 18px; }
        .monto.gasto { color: #dc2626; }
        .total { background: #f8fafc; padding: 20px; border-radius: 8px; margin-top: 15px; text-align: center; }
        .total-number { font-size: 24px; font-weight: bold; }
        .total-cobrar { color: #059669; }
        .total-pagar { color: #dc2626; }
        .no-data { text-align: center; color: #64748b; padding: 20px; background: #f8fafc; border-radius: 8px; }
        .footer { background: #f8fafc; padding: 20px; text-align: center; color: #64748b; font-size: 12px; }
        .balance { background: #f1f5f9; padding: 25px; border-radius: 8px; text-align: center; margin-top: 20px; }
        .balance-positive { color: #059669; }
        .balance-negative { color: #dc2626; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>💰 Cobros del Día</h1>
            <p>Hola ' . htmlspecialchars($userName) . ' - ' . $todayDate . '</p>
        </div>

        <div class="content">';

    // CLIENTES QUE DEBEN PAGAR
    if (!empty($clientes)) {
        $html .= '
            <div class="section">
                <h2>👥 Estos clientes deben pagar hoy:</h2>';

        foreach ($clientes as $cliente) {
            $atrasoText = $cliente['dias_atraso'] > 0 ? ' (' . $cliente['dias_atraso'] . ' días atrasado)' : '';
            $html .= '
                <div class="cliente-item">
                    <div>
                        <div class="nombre">' . htmlspecialchars($cliente['cliente_nombre']) . '</div>
                        ' . ($atrasoText ? '<div class="detalle" style="color: #dc2626;">' . $atrasoText . '</div>' : '') . '
                    </div>
                    <div class="monto">Q' . number_format($cliente['monto'], 0) . '</div>
                </div>';
        }

        $html .= '
                <div class="total">
                    <div class="total-number total-cobrar">Total: Q' . number_format($totalClientes, 0) . '</div>
                </div>
            </div>';
    } else {
        $html .= '
            <div class="section">
                <h2>👥 Estos clientes deben pagar hoy:</h2>
                <div class="no-data">✅ No hay clientes por cobrar hoy</div>
            </div>';
    }

    // CUENTAS POR PAGAR
    if (!empty($cuentas)) {
        $html .= '
            <div class="section">
                <h2>💳 Cuentas a pagar:</h2>';

        foreach ($cuentas as $cuenta) {
            $atrasoText = $cuenta['dias_atraso'] > 0 ? ' (' . $cuenta['dias_atraso'] . ' días atrasado)' : '';
            $html .= '
                <div class="cuenta-item">
                    <div>
                        <div class="nombre">' . htmlspecialchars($cuenta['app_nombre']) . '</div>
                        <div class="detalle">' . htmlspecialchars($cuenta['correo']) . $atrasoText . '</div>
                    </div>
                    <div class="monto gasto">Q' . number_format($cuenta['monto'], 0) . '</div>
                </div>';
        }

        $html .= '
                <div class="total">
                    <div class="total-number total-pagar">Total: Q' . number_format($totalCuentas, 0) . '</div>
                </div>
            </div>';
    } else {
        $html .= '
            <div class="section">
                <h2>💳 Cuentas a pagar:</h2>
                <div class="no-data">✅ No tienes cuentas por pagar hoy</div>
            </div>';
    }

    // RESUMEN FINAL
    if ($totalClientes > 0 || $totalCuentas > 0) {
        $balance = $totalClientes - $totalCuentas;
        $balanceClass = $balance >= 0 ? 'balance-positive' : 'balance-negative';
        $balanceText = $balance >= 0 ? 'Ganancia neta' : 'Déficit';

        $html .= '
            <div class="balance">
                <h3 style="margin: 0 0 15px 0; color: #1e293b;">📊 Resumen del día</h3>
                <div style="margin-bottom: 15px; font-size: 16px;">
                    <span style="color: #059669; font-weight: bold;">Por cobrar: Q' . number_format($totalClientes, 0) . '</span>
                    <span style="margin: 0 15px; color: #64748b;">-</span>
                    <span style="color: #dc2626; font-weight: bold;">Por pagar: Q' . number_format($totalCuentas, 0) . '</span>
                </div>
                <div style="font-size: 20px; font-weight: bold;" class="' . $balanceClass . '">
                    ' . $balanceText . ': Q' . number_format(abs($balance), 0) . '
                </div>
            </div>';
    }

    $html .= '
        </div>

        <div class="footer">
            <p><strong>Suscrip Manager</strong> - Generado el ' . date('d/m/Y H:i') . '</p>
        </div>
    </div>
</body>
</html>';

    return $html;
}
