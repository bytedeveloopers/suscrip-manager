<?php
// Configuración SMTP para Suscrip Manager
// Este archivo debe configurarse con variables de entorno para seguridad

require_once __DIR__ . '/../../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

function getMailer()
{
    $mail = new PHPMailer(true);

    try {
        // Configuración del servidor SMTP
        $mail->isSMTP();
        $mail->SMTPDebug = SMTP::DEBUG_OFF; // Cambiar a DEBUG_SERVER en desarrollo
        $mail->SMTPAuth = true;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

        // Configuración desde variables de entorno o valores por defecto
        $mail->Host = $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com';
        $mail->Port = $_ENV['SMTP_PORT'] ?? 587;
        $mail->Username = $_ENV['SMTP_USERNAME'] ?? '';
        $mail->Password = $_ENV['SMTP_PASSWORD'] ?? '';

        // Configurar remitente
        $fromEmail = $_ENV['SMTP_FROM_EMAIL'] ?? $_ENV['SMTP_USERNAME'] ?? '';
        $fromName = $_ENV['SMTP_FROM_NAME'] ?? 'Suscrip Manager';

        if ($fromEmail) {
            $mail->setFrom($fromEmail, $fromName);
        }

        // Configuración adicional
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';
        $mail->isHTML(true);

        return $mail;
    } catch (Exception $e) {
        error_log("Error configurando PHPMailer: {$e->getMessage()}");
        throw new Exception("Error en configuración de email: {$e->getMessage()}");
    }
}

/**
 * Función de compatibilidad para el código existente
 * Mantiene la funcionalidad actual mientras se migra
 */
function getMailerLegacy()
{
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->SMTPDebug = SMTP::DEBUG_OFF;
        $mail->SMTPAuth = true;

        // IMPORTANTE: Configurar estas credenciales mediante variables de entorno
        // NO incluir credenciales reales en este archivo para GitHub
        $mail->Host = 'smtp.gmail.com';
        $mail->Username = 'TU_EMAIL@gmail.com'; // Reemplazar con variable de entorno
        $mail->Password = 'TU_APP_PASSWORD';   // Reemplazar con variable de entorno
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        // Configurar remitente
        $mail->setFrom('TU_EMAIL@gmail.com', 'Suscrip Manager');

        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';
        $mail->isHTML(true);

        return $mail;
    } catch (Exception $e) {
        error_log("Error configurando PHPMailer: {$e->getMessage()}");
        throw new Exception("Error en configuración de email: {$e->getMessage()}");
    }
}

// Función para cargar configuración desde archivo .env si existe
function loadEnvIfExists()
{
    $envFile = __DIR__ . '/../../.env';
    if (file_exists($envFile)) {
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos($line, '#') === 0) continue; // Skip comments
            if (strpos($line, '=') !== false) {
                list($name, $value) = explode('=', $line, 2);
                $name = trim($name);
                $value = trim($value, '"\''); // Remove quotes
                $_ENV[$name] = $value;
                putenv("$name=$value");
            }
        }
    }
}

// Cargar variables de entorno al incluir este archivo
loadEnvIfExists();

/**
 * INSTRUCCIONES DE CONFIGURACIÓN:
 *
 * 1. Crear archivo .env en la raíz del backend con:
 *    SMTP_HOST=smtp.gmail.com
 *    SMTP_PORT=587
 *    SMTP_USERNAME=tu-email@gmail.com
 *    SMTP_PASSWORD=tu-app-password
 *    SMTP_FROM_EMAIL=tu-email@gmail.com
 *    SMTP_FROM_NAME="Suscrip Manager"
 *
 * 2. O configurar variables de entorno del servidor:
 *    export SMTP_USERNAME="tu-email@gmail.com"
 *    export SMTP_PASSWORD="tu-app-password"
 *
 * 3. Para Gmail, usar App Password:
 *    - Habilitar 2FA en Gmail
 *    - Generar App Password en configuración de seguridad
 *    - Usar esa contraseña en SMTP_PASSWORD
 */
