<?php

require_once __DIR__ . '/../config/smtp.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Servicio de emails para notificaciones diarias
 * Envía resúmenes de cobros y cuentas por pagar por owner
 */
class EmailService
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = getDbConnection();
    }

    /**
     * Enviar email diario de resumen a un owner específico
     * @param int $ownerId ID del owner
     * @param array $summaryData Datos del resumen diario
     * @return bool True si se envió exitosamente
     */
    public function sendDailySummaryEmail($ownerId, $summaryData)
    {
        try {
            // Obtener datos del owner (email)
            $owner = $this->getOwnerData($ownerId);
            if (!$owner || !$owner['email']) {
                error_log("Owner {$ownerId} no tiene email configurado");
                return false;
            }

            // Verificar si hay datos para enviar
            $hasCobros = !empty($summaryData['cobros_hoy']);
            $hasCuentas = !empty($summaryData['cuentas_hoy']);

            if (!$hasCobros && !$hasCuentas) {
                // No hay datos importantes para enviar
                return true;
            }

            // Generar contenido del email
            $subject = $this->generateSubject($summaryData);
            $htmlBody = $this->generateHtmlBody($owner, $summaryData);
            $textBody = $this->generateTextBody($owner, $summaryData);

            // Enviar email
            $sent = $this->sendHtmlEmail($owner['email'], $subject, $htmlBody, $textBody);

            if ($sent) {
                $this->logEmailSent($ownerId, $owner['email'], $subject, 'daily_summary');
            } else {
                error_log("Failed to send daily summary email to owner {$ownerId}");
            }

            return $sent;
        } catch (Exception $e) {
            error_log("Error sending daily summary email to owner {$ownerId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtener datos del owner (usuario)
     */
    private function getOwnerData($ownerId)
    {
        $stmt = $this->pdo->prepare("
            SELECT id, email, nombre, telefono
            FROM users
            WHERE id = :owner_id
        ");
        $stmt->execute([':owner_id' => $ownerId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Generar asunto del email
     */
    private function generateSubject($summaryData)
    {
        $fecha = date('d/m/Y');
        $cobrosCount = count($summaryData['cobros_hoy'] ?? []);
        $cuentasCount = count($summaryData['cuentas_hoy'] ?? []);

        $parts = [];
        if ($cobrosCount > 0) {
            $parts[] = "{$cobrosCount} cobro" . ($cobrosCount > 1 ? 's' : '');
        }
        if ($cuentasCount > 0) {
            $parts[] = "{$cuentasCount} cuenta" . ($cuentasCount > 1 ? 's' : '') . " por pagar";
        }

        if (empty($parts)) {
            return "📊 Resumen diario - {$fecha}";
        }

        return "📊 Resumen diario - " . implode(' y ', $parts) . " - {$fecha}";
    }

    /**
     * Generar cuerpo HTML del email
     */
    private function generateHtmlBody($owner, $summaryData)
    {
        $fecha = date('d/m/Y');
        $cobros = $summaryData['cobros_hoy'] ?? [];
        $cuentas = $summaryData['cuentas_hoy'] ?? [];

        $html = '<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resumen Diario</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
        .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; }
        .section { background: white; margin: 20px 0; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .section-title { color: #2c3e50; font-size: 18px; font-weight: bold; margin-bottom: 15px; border-bottom: 2px solid #3498db; padding-bottom: 5px; }
        .item { display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #ecf0f1; }
        .item:last-child { border-bottom: none; }
        .client-name { font-weight: bold; color: #2c3e50; }
        .amount { font-weight: bold; color: #27ae60; font-size: 16px; }
        .amount.due { color: #e74c3c; }
        .summary { background: #3498db; color: white; padding: 15px; border-radius: 8px; text-align: center; margin: 20px 0; }
        .no-data { text-align: center; color: #7f8c8d; padding: 20px; font-style: italic; }
        .footer { text-align: center; margin-top: 30px; padding: 20px; color: #7f8c8d; font-size: 12px; }
        @media (max-width: 600px) {
            body { padding: 10px; }
            .header, .content { padding: 20px; }
            .item { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>📊 Resumen Diario</h1>
        <p>Hola ' . htmlspecialchars($owner['nombre']) . '</p>
        <p><strong>' . $fecha . '</strong></p>
    </div>

    <div class="content">';

        // Sección de cobros
        if (!empty($cobros)) {
            $totalCobros = array_sum(array_column($cobros, 'monto_total'));

            $html .= '
        <div class="section">
            <div class="section-title">💰 Cobros Pendientes Hoy (' . count($cobros) . ')</div>';

            foreach ($cobros as $cobro) {
                $html .= '
            <div class="item">
                <div>
                    <div class="client-name">' . htmlspecialchars($cobro['cliente_nombre']) . '</div>
                    <small style="color: #7f8c8d;">' . htmlspecialchars($cobro['apps']) . '</small>
                </div>
                <div class="amount">Q' . number_format($cobro['monto_total'], 2) . '</div>
            </div>';
            }

            $html .= '
            <div class="summary">
                Total a cobrar: <strong>Q' . number_format($totalCobros, 2) . '</strong>
            </div>
        </div>';
        }

        // Sección de cuentas por pagar
        if (!empty($cuentas)) {
            $totalCuentas = array_sum(array_column($cuentas, 'monto_cuenta'));

            $html .= '
        <div class="section">
            <div class="section-title">💳 Cuentas por Pagar Hoy (' . count($cuentas) . ')</div>';

            foreach ($cuentas as $cuenta) {
                $html .= '
            <div class="item">
                <div>
                    <div class="client-name">' . htmlspecialchars($cuenta['nombre_cuenta']) . '</div>
                    <small style="color: #7f8c8d;">Vence: ' . date('d/m/Y', strtotime($cuenta['fecha_vencimiento'])) . '</small>
                </div>
                <div class="amount due">Q' . number_format($cuenta['monto_cuenta'], 2) . '</div>
            </div>';
            }

            $html .= '
            <div class="summary" style="background: #e74c3c;">
                Total a pagar: <strong>Q' . number_format($totalCuentas, 2) . '</strong>
            </div>
        </div>';
        }

        // Si no hay datos
        if (empty($cobros) && empty($cuentas)) {
            $html .= '
        <div class="section">
            <div class="no-data">
                🎉 ¡Excelente! No tienes cobros ni cuentas pendientes para hoy.
            </div>
        </div>';
        }

        $html .= '
    </div>

    <div class="footer">
        <p>Este es un resumen automático de tu Sistema de Suscripciones</p>
        <p>Para ver más detalles, visita tu panel de control</p>
    </div>
</body>
</html>';

        return $html;
    }

    /**
     * Generar versión de texto plano
     */
    private function generateTextBody($owner, $summaryData)
    {
        $fecha = date('d/m/Y');
        $cobros = $summaryData['cobros_hoy'] ?? [];
        $cuentas = $summaryData['cuentas_hoy'] ?? [];

        $text = "RESUMEN DIARIO - {$fecha}\n";
        $text .= "Hola {$owner['nombre']}\n\n";

        // Cobros pendientes
        if (!empty($cobros)) {
            $totalCobros = array_sum(array_column($cobros, 'monto_total'));
            $text .= "COBROS PENDIENTES HOY (" . count($cobros) . "):\n";
            $text .= str_repeat("=", 40) . "\n";

            foreach ($cobros as $cobro) {
                $text .= "• {$cobro['cliente_nombre']} - Q" . number_format($cobro['monto_total'], 2) . "\n";
                $text .= "  ({$cobro['apps']})\n";
            }

            $text .= "\nTOTAL A COBRAR: Q" . number_format($totalCobros, 2) . "\n\n";
        }

        // Cuentas por pagar
        if (!empty($cuentas)) {
            $totalCuentas = array_sum(array_column($cuentas, 'monto_cuenta'));
            $text .= "CUENTAS POR PAGAR HOY (" . count($cuentas) . "):\n";
            $text .= str_repeat("=", 40) . "\n";

            foreach ($cuentas as $cuenta) {
                $text .= "• {$cuenta['nombre_cuenta']} - Q" . number_format($cuenta['monto_cuenta'], 2) . "\n";
                $text .= "  (Vence: " . date('d/m/Y', strtotime($cuenta['fecha_vencimiento'])) . ")\n";
            }

            $text .= "\nTOTAL A PAGAR: Q" . number_format($totalCuentas, 2) . "\n\n";
        }

        // Si no hay datos
        if (empty($cobros) && empty($cuentas)) {
            $text .= "¡Excelente! No tienes cobros ni cuentas pendientes para hoy.\n\n";
        }

        $text .= "---\n";
        $text .= "Este es un resumen automático de tu Sistema de Suscripciones\n";
        $text .= "Para ver más detalles, visita tu panel de control\n";

        return $text;
    }

    /**
     * Enviar email con HTML y texto plano
     */
    private function sendHtmlEmail($to, $subject, $htmlBody, $textBody)
    {
        try {
            $mail = getMailer();
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = $textBody;

            return $mail->send();
        } catch (Exception $e) {
            error_log("Error enviando email HTML: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Registrar email enviado en log
     */
    private function logEmailSent($ownerId, $email, $subject, $type)
    {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO email_log (owner_id, email_to, subject, type, sent_at)
                VALUES (:owner_id, :email_to, :subject, :type, NOW())
            ");

            $stmt->execute([
                ':owner_id' => $ownerId,
                ':email_to' => $email,
                ':subject' => $subject,
                ':type' => $type
            ]);
        } catch (Exception $e) {
            // Log opcional, no interrumpir si falla
            error_log("Error logging email: " . $e->getMessage());
        }
    }
}
