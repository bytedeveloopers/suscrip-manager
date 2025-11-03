<?php

/**
 * Cron Job Diario - Envío automático de emails a las 8:00 AM
 *
 * INSTRUCCIONES PARA CONFIGURAR:
 *
 * 1. Para Linux/Mac (crontab):
 *    Ejecutar: crontab -e
 *    Agregar línea: 0 8 * * * cd /c/xampp/htdocs/suscrip-manager/backend && php src/cron/daily_email_cron.php
 *
 * 2. Para Windows (Task Scheduler):
 *    - Abrir Task Scheduler
 *    - Crear tarea básica
 *    - Nombre: "Suscrip Manager Daily Emails"
 *    - Disparador: Diario a las 8:00 AM
 *    - Acción: Iniciar programa
 *    - Programa: C:\xampp\php\php.exe
 *    - Argumentos: "C:\xampp\htdocs\suscrip-manager\backend\src\cron\daily_email_cron.php"
 *
 * 3. Para XAMPP (alternativa simple):
 *    Crear archivo .bat y programar en Windows:
 *    @echo off
 *    cd /d "C:\xampp\htdocs\suscrip-manager\backend"
 *    C:\xampp\php\php.exe src/cron/daily_email_cron.php
 */

// Log de inicio
error_log("📧 DAILY_CRON: Iniciando envío automático de emails - " . date('Y-m-d H:i:s'));

try {
    // Verificar que es la hora correcta (entre 7:00 AM y 10:00 AM)
    $currentHour = (int)date('H');
    $forceTime = isset($_ENV['FORCE_CRON_TIME']) && $_ENV['FORCE_CRON_TIME'] === 'true';

    if (!$forceTime && ($currentHour < 7 || $currentHour > 10)) {
        error_log("📧 DAILY_CRON: Fuera de horario permitido (${currentHour}h). Solo entre 7:00-10:00 AM.");
        exit(0);
    }

    if ($forceTime) {
        error_log("📧 DAILY_CRON: Ejecutando en modo FORZADO para pruebas");
    }

    // Conectar a base de datos
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../config/smtp.php';

    $db = getDbConnection();

    // Verificar que no se haya enviado hoy
    $today = date('Y-m-d');
    $checkStmt = $db->prepare("
        SELECT COUNT(*) as sent_today
        FROM email_log
        WHERE DATE(created_at) = ?
        AND type = 'daily_cron'
        AND success = 1
    ");
    $checkStmt->execute([$today]);
    $sentToday = $checkStmt->fetch()['sent_today'];

    if ($sentToday > 0) {
        error_log("📧 DAILY_CRON: Ya se enviaron emails hoy ($sentToday). Saltando ejecución.");
        exit(0);
    }

    // Lista de usuarios para enviar emails
    $users = [
        ['email' => 'Brennergranados@gmail.com', 'name' => 'Brenner Granados'],
        ['email' => 'Tecnocell0712@gmail.com', 'name' => 'Tecnocell']  // Si existe
    ];

    $emailsSent = 0;
    $errors = [];

    foreach ($users as $user) {
        try {
            error_log("📧 DAILY_CRON: Procesando usuario: " . $user['email']);

            // Verificar que el usuario existe en la BD
            $userCheckStmt = $db->prepare("SELECT email, name FROM users WHERE email = ?");
            $userCheckStmt->execute([$user['email']]);
            $dbUser = $userCheckStmt->fetch();

            if (!$dbUser) {
                error_log("📧 DAILY_CRON: Usuario no encontrado en BD: " . $user['email']);
                continue;
            }

            // Obtener datos del usuario
            $emailData = getUserEmailData($db, $user['email']);

            // Solo enviar si hay datos relevantes
            if ($emailData['clientes_count'] > 0 || $emailData['cuentas_count'] > 0) {

                // Generar y enviar email
                $success = sendDailyEmail($dbUser, $emailData);

                if ($success) {
                    $emailsSent++;
                    error_log("📧 DAILY_CRON: ✅ Email enviado a " . $user['email']);

                    // Log de éxito
                    logEmailResult($db, $user['email'], 'daily_cron', true, null);
                } else {
                    $errors[] = "Error enviando a " . $user['email'];
                    error_log("📧 DAILY_CRON: ❌ Error enviando a " . $user['email']);

                    // Log de error
                    logEmailResult($db, $user['email'], 'daily_cron', false, 'Error en envío');
                }
            } else {
                error_log("📧 DAILY_CRON: 📝 No hay datos para enviar a " . $user['email']);

                // Log de omisión
                logEmailResult($db, $user['email'], 'daily_cron', true, 'Sin datos para enviar');
            }
        } catch (Exception $e) {
            $errors[] = "Error con usuario " . $user['email'] . ": " . $e->getMessage();
            error_log("📧 DAILY_CRON: ❌ Error procesando " . $user['email'] . ": " . $e->getMessage());

            // Log de error
            logEmailResult($db, $user['email'], 'daily_cron', false, $e->getMessage());
        }
    }

    // Log final
    error_log("📧 DAILY_CRON: ✅ Completado. Emails enviados: $emailsSent. Errores: " . count($errors));

    if (count($errors) > 0) {
        error_log("📧 DAILY_CRON: Errores encontrados: " . implode(', ', $errors));
    }
} catch (Exception $e) {
    error_log("📧 DAILY_CRON: ❌ ERROR FATAL: " . $e->getMessage());
}

error_log("📧 DAILY_CRON: Finalizando - " . date('Y-m-d H:i:s'));

/**
 * Obtener datos del email para un usuario
 */
function getUserEmailData($db, $userEmail)
{
    // Clientes que deben pagar hoy (incluyendo atrasados)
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

    // Cuentas por pagar hoy (incluyendo atrasadas)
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

    return [
        'clientes' => $clientes,
        'cuentas' => $cuentas,
        'clientes_count' => count($clientes),
        'cuentas_count' => count($cuentas),
        'total_clientes' => $totalClientes,
        'total_cuentas' => $totalCuentas
    ];
}

/**
 * Enviar email diario
 */
function sendDailyEmail($user, $emailData)
{
    try {
        $mail = getMailer();
        $mail->addAddress($user['email'], $user['name']);
        $mail->isHTML(true);

        // Generar subject dinámico
        $subject = '💰 Cobros del día ' . date('d/m/Y');
        if ($emailData['clientes_count'] > 0) {
            $subject .= ' - ' . $emailData['clientes_count'] . ' cliente' . ($emailData['clientes_count'] > 1 ? 's' : '') . ' (Q' . number_format($emailData['total_clientes'], 0) . ')';
        }
        if ($emailData['cuentas_count'] > 0) {
            $subject .= ' | Pagar: Q' . number_format($emailData['total_cuentas'], 0);
        }

        $mail->Subject = $subject;
        $mail->Body = generateCronEmailHTML($user, $emailData);
        $mail->AltBody = 'Resumen automático diario de cobros y pagos';

        return $mail->send();
    } catch (Exception $e) {
        error_log("📧 Error enviando email: " . $e->getMessage());
        return false;
    }
}

/**
 * Generar HTML del email
 */
function generateCronEmailHTML($user, $data)
{
    $todayDate = date('d/m/Y');
    $userName = $user['name'];

    $html = '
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
        .item { display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #f1f5f9; }
        .item:last-child { border-bottom: none; }
        .nombre { font-weight: bold; color: #1e293b; }
        .detalle { color: #64748b; font-size: 14px; }
        .monto { font-weight: bold; color: #059669; font-size: 18px; }
        .monto.gasto { color: #dc2626; }
        .total { background: #f8fafc; padding: 20px; border-radius: 8px; margin-top: 15px; text-align: center; }
        .total-number { font-size: 24px; font-weight: bold; }
        .total-cobrar { color: #059669; }
        .total-pagar { color: #dc2626; }
        .balance { background: #f1f5f9; padding: 25px; border-radius: 8px; text-align: center; margin-top: 20px; }
        .balance-positive { color: #059669; }
        .balance-negative { color: #dc2626; }
        .footer { background: #f8fafc; padding: 20px; text-align: center; color: #64748b; font-size: 12px; }
        .no-data { text-align: center; color: #64748b; padding: 20px; background: #f8fafc; border-radius: 8px; }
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
    if (!empty($data['clientes'])) {
        $html .= '
            <div class="section">
                <h2>👥 Estos clientes deben pagar hoy:</h2>';

        foreach ($data['clientes'] as $cliente) {
            $atrasoText = $cliente['dias_atraso'] > 0 ? ' (' . $cliente['dias_atraso'] . ' días atrasado)' : '';
            $atrasoClass = $cliente['dias_atraso'] > 0 ? 'style="color: #dc2626;"' : '';

            $html .= '
                <div class="item">
                    <div>
                        <div class="nombre">' . htmlspecialchars($cliente['cliente_nombre']) . '</div>
                        ' . ($atrasoText ? '<div class="detalle" ' . $atrasoClass . '>' . $atrasoText . '</div>' : '') . '
                    </div>
                    <div class="monto">Q' . number_format($cliente['monto'], 0) . '</div>
                </div>';
        }

        $html .= '
                <div class="total">
                    <div class="total-number total-cobrar">Total: Q' . number_format($data['total_clientes'], 0) . '</div>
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
    if (!empty($data['cuentas'])) {
        $html .= '
            <div class="section">
                <h2>💳 Cuentas a pagar:</h2>';

        foreach ($data['cuentas'] as $cuenta) {
            $atrasoText = $cuenta['dias_atraso'] > 0 ? ' (' . $cuenta['dias_atraso'] . ' días atrasado)' : '';
            $atrasoClass = $cuenta['dias_atraso'] > 0 ? 'style="color: #dc2626;"' : '';

            $html .= '
                <div class="item">
                    <div>
                        <div class="nombre">' . htmlspecialchars($cuenta['app_nombre']) . '</div>
                        <div class="detalle" ' . $atrasoClass . '>' . htmlspecialchars($cuenta['correo']) . $atrasoText . '</div>
                    </div>
                    <div class="monto gasto">Q' . number_format($cuenta['monto'], 0) . '</div>
                </div>';
        }

        $html .= '
                <div class="total">
                    <div class="total-number total-pagar">Total: Q' . number_format($data['total_cuentas'], 0) . '</div>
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
    if ($data['total_clientes'] > 0 || $data['total_cuentas'] > 0) {
        $balance = $data['total_clientes'] - $data['total_cuentas'];
        $balanceClass = $balance >= 0 ? 'balance-positive' : 'balance-negative';
        $balanceText = $balance >= 0 ? 'Ganancia neta' : 'Déficit';

        $html .= '
            <div class="balance">
                <h3 style="margin: 0 0 15px 0; color: #1e293b;">📊 Resumen del día</h3>
                <div style="margin-bottom: 15px; font-size: 16px;">
                    <span style="color: #059669; font-weight: bold;">Por cobrar: Q' . number_format($data['total_clientes'], 0) . '</span>
                    <span style="margin: 0 15px; color: #64748b;">-</span>
                    <span style="color: #dc2626; font-weight: bold;">Por pagar: Q' . number_format($data['total_cuentas'], 0) . '</span>
                </div>
                <div style="font-size: 22px; font-weight: bold;" class="' . $balanceClass . '">
                    ' . $balanceText . ': Q' . number_format(abs($balance), 0) . '
                </div>
            </div>';
    }

    $html .= '
        </div>

        <div class="footer">
            <p><strong>Suscrip Manager</strong> - Email automático enviado a las 8:00 AM</p>
            <p>Generado el ' . date('d/m/Y H:i') . '</p>
        </div>
    </div>
</body>
</html>';

    return $html;
}

/**
 * Log resultado del email
 */
function logEmailResult($db, $email, $type, $success, $error = null)
{
    try {
        $stmt = $db->prepare("
            INSERT INTO email_log (email, type, success, error_message, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$email, $type, $success ? 1 : 0, $error]);
    } catch (Exception $e) {
        error_log("📧 Error logging email result: " . $e->getMessage());
    }
}
