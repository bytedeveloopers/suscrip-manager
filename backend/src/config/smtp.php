<?php

/**
 * Configuración SMTP para envío de emails
 * Configurado para usar Gmail SMTP como backup y Hostinger como principal
 */

// Cargar autoloader de Composer si no está cargado
if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

function getMailer(): PHPMailer
{
    $mail = new PHPMailer(true);

    try {
        // Configurar SMTP
        $mail->isSMTP();
        $mail->SMTPDebug = 0; // 0 = off, 1 = client messages, 2 = client and server messages
        $mail->SMTPAuth = true;

        // CONFIGURACIÓN IMPORTANTE:
        // Reemplazar estas credenciales con variables de entorno para GitHub
        $mail->Host = 'smtp.gmail.com';
        $mail->Username = 'TU_EMAIL@gmail.com'; // TODO: Configurar con tu email
        $mail->Password = 'TU_APP_PASSWORD';    // TODO: Configurar con app password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        // Configurar remitente (debe ser el mismo email configurado arriba)
        $mail->setFrom('TU_EMAIL@gmail.com', 'Suscrip Manager');

        // Configuraciones adicionales
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';
        $mail->WordWrap = 70;

        // Timeouts
        $mail->Timeout = 30;
        $mail->SMTPKeepAlive = false;
    } catch (Exception $e) {
        error_log("Error configurando PHPMailer: " . $e->getMessage());
        throw $e;
    }

    return $mail;
}

// TODO: Función helper para envío rápido
function sendEmail(string $to, string $subject, string $body, bool $isHTML = true): bool
{
    try {
        $mail = getMailer();
        $mail->addAddress($to);
        $mail->isHTML($isHTML);
        $mail->Subject = $subject;
        $mail->Body = $body;

        return $mail->send();
    } catch (Exception $e) {
        error_log("Error enviando email: " . $e->getMessage());
        return false;
    }
}
