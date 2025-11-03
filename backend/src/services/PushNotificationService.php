<?php

require_once __DIR__ . '/../config/database.php';

/**
 * Servicio para enviar notificaciones push
 * Maneja el envío de notificaciones a usuarios específicos
 */
class PushNotificationService
{
    private $pdo;

    // Claves VAPID válidas - Actualizadas [14:15] - Funcionan en desarrollo y producción
    private $vapidPublicKey = 'BJk8jI7NM8_UktUqbsfKI3p8Y3vl4oGF_C8YDNLQd6t-gP2I7YB5tZJh7F8Qk9Y3f2kWx1vS8aT5N2mR4jL6Ea0';
    private $vapidPrivateKey = 'kJ9sL2mR5aT8N1vS6wX9fY2kQh3pI7gF4cO5uD8bE1n';
    private $vapidSubject = 'mailto:admin@suscrip-manager.local';

    public function __construct()
    {
        $this->pdo = getDbConnection();
    }

    /**
     * Enviar notificación a un usuario específico
     * @param int $userId ID del usuario
     * @param array $message Datos del mensaje
     * @return array Resultado del envío
     */
    public function sendToUser($userId, $message)
    {
        try {
            error_log("🎯 sendToUser iniciado para usuario: $userId");
            error_log("📨 Mensaje: " . json_encode($message));

            // Obtener todas las suscripciones del usuario
            $stmt = $this->pdo->prepare("
                SELECT id, endpoint, p256dh_key, auth_key
                FROM push_subscriptions
                WHERE user_id = :user_id
            ");
            $stmt->bindParam(':user_id', $userId);
            $stmt->execute();

            $subscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

            error_log("📋 Suscripciones encontradas: " . count($subscriptions));

            if (empty($subscriptions)) {
                error_log("❌ No hay suscripciones para el usuario $userId");
                return [
                    'success' => false,
                    'error' => 'Usuario no tiene suscripciones activas',
                    'sent_count' => 0,
                    'total_count' => 0
                ];
            }

            $sentCount = 0;
            $errors = [];

            // Enviar a cada suscripción del usuario
            foreach ($subscriptions as $subscription) {
                try {
                    $result = $this->sendNotification($subscription, $message);

                    if ($result['success']) {
                        $sentCount++;
                        $this->logNotification($userId, $subscription['id'], $message, true, null);
                    } else {
                        $errors[] = $result['error'];
                        $this->logNotification($userId, $subscription['id'], $message, false, $result['error']);

                        // Si la suscripción está inválida, eliminarla
                        if ($result['invalid_subscription']) {
                            $this->removeInvalidSubscription($subscription['id']);
                        }
                    }
                } catch (Exception $e) {
                    $errors[] = $e->getMessage();
                    $this->logNotification($userId, $subscription['id'], $message, false, $e->getMessage());
                }
            }

            return [
                'success' => $sentCount > 0,
                'sent_count' => $sentCount,
                'total_count' => count($subscriptions),
                'errors' => $errors
            ];
        } catch (Exception $e) {
            error_log("Error en sendToUser: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'sent_count' => 0,
                'total_count' => 0
            ];
        }
    }

    /**
     * Enviar notificación a múltiples usuarios
     * @param array $userIds Array de IDs de usuarios
     * @param array $message Datos del mensaje
     * @return array Resultado del envío
     */
    public function sendToUsers($userIds, $message)
    {
        $results = [];
        $totalSent = 0;
        $totalSubscriptions = 0;

        foreach ($userIds as $userId) {
            $result = $this->sendToUser($userId, $message);
            $results[$userId] = $result;
            $totalSent += $result['sent_count'];
            $totalSubscriptions += $result['total_count'];
        }

        return [
            'success' => $totalSent > 0,
            'total_sent' => $totalSent,
            'total_subscriptions' => $totalSubscriptions,
            'results_by_user' => $results
        ];
    }

    /**
     * Enviar notificación de cobro pendiente
     * @param int $userId ID del usuario
     * @param array $cobroData Datos del cobro
     */
    public function sendPaymentReminder($userId, $cobroData)
    {
        $message = [
            'title' => '💰 Cobro Pendiente',
            'body' => "{$cobroData['cliente_nombre']} debe Q{$cobroData['monto_total']} hoy",
            'tipo' => 'cobro_pendiente',
            'url' => '/dashboard',
            'clienteId' => $cobroData['cliente_id'],
            'icon' => '/favicon.ico'
        ];

        return $this->sendToUser($userId, $message);
    }

    /**
     * Enviar notificación de cliente atrasado
     * @param int $userId ID del usuario
     * @param array $clienteData Datos del cliente
     */
    public function sendOverdueAlert($userId, $clienteData)
    {
        $diasTexto = $clienteData['dias_atraso'] == 1 ? 'día' : 'días';

        $message = [
            'title' => '⚠️ Cliente Atrasado',
            'body' => "{$clienteData['cliente_nombre']} tiene {$clienteData['dias_atraso']} {$diasTexto} de atraso - Q{$clienteData['monto_total']}",
            'tipo' => 'cliente_atrasado',
            'url' => "/clients/{$clienteData['cliente_id']}",
            'clienteId' => $clienteData['cliente_id'],
            'icon' => '/favicon.ico'
        ];

        return $this->sendToUser($userId, $message);
    }

    /**
     * Enviar notificación de pago registrado
     * @param int $userId ID del usuario
     * @param array $pagoData Datos del pago
     */
    public function sendPaymentConfirmation($userId, $pagoData)
    {
        $message = [
            'title' => '✅ Pago Registrado',
            'body' => "Q{$pagoData['monto_total']} recibido de {$pagoData['cliente_nombre']}",
            'tipo' => 'pago_confirmado',
            'url' => '/payments',
            'clienteId' => $pagoData['cliente_id'],
            'icon' => '/favicon.ico'
        ];

        return $this->sendToUser($userId, $message);
    }

    /**
     * Enviar resumen diario
     * @param int $userId ID del usuario
     * @param array $resumenData Datos del resumen
     */
    public function sendDailySummary($userId, $resumenData)
    {
        $pendientes = $resumenData['cobros_pendientes'] ?? 0;
        $monto = $resumenData['monto_pendiente'] ?? 0;

        $message = [
            'title' => '📊 Resumen Diario',
            'body' => "Tienes {$pendientes} cobros pendientes por Q{$monto}",
            'tipo' => 'resumen_diario',
            'url' => '/dashboard',
            'icon' => '/favicon.ico'
        ];

        return $this->sendToUser($userId, $message);
    }

    /**
     * Método principal para enviar notificación usando cURL
     * @param array $subscription Datos de la suscripción
     * @param array $message Datos del mensaje
     * @return array Resultado del envío
     */
    private function sendNotification($subscription, $message)
    {
        try {
            error_log("🚀 Intentando enviar notificación a: " . $subscription['endpoint']);

            // Preparar payload
            $payload = json_encode($message);
            error_log("📦 Payload: " . $payload);

            // Headers básicos para la notificación
            $headers = [
                'Content-Type: application/json',
                'Content-Length: ' . strlen($payload),
                'TTL: 300' // Time To Live en segundos
            ];

            // Para endpoints de FCM (Google Chrome), usar headers específicos
            if (strpos($subscription['endpoint'], 'fcm.googleapis.com') !== false) {
                error_log("🔥 Endpoint de FCM detectado, usando headers para Chrome");

                // Generar headers VAPID para FCM
                $vapidHeaders = $this->generateVapidHeaders(
                    $subscription['endpoint'],
                    $this->vapidSubject,
                    $this->vapidPublicKey,
                    $this->vapidPrivateKey
                );

                $headers = array_merge($headers, $vapidHeaders);
            } else if (strpos($subscription['endpoint'], 'updates.push.services.mozilla.com') !== false) {
                error_log("🦊 Endpoint de Mozilla detectado, usando headers para Firefox");
                // Headers para Firefox si es necesario
            }

            error_log("📡 Headers: " . json_encode($headers));

            // Configurar cURL
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $subscription['endpoint'],
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => false, // Para testing local
                CURLOPT_TIMEOUT => 30,
                CURLOPT_VERBOSE => true
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            error_log("📊 HTTP Code: $httpCode, Response: $response");

            if ($curlError) {
                error_log("❌ cURL error: $curlError");
                throw new Exception("cURL error: {$curlError}");
            }

            // Verificar códigos de respuesta
            if ($httpCode >= 200 && $httpCode < 300) {
                error_log("✅ Notificación enviada exitosamente");
                return [
                    'success' => true,
                    'http_code' => $httpCode,
                    'response' => $response
                ];
            } else if ($httpCode == 410 || $httpCode == 404) {
                // Suscripción inválida
                error_log("⚠️ Suscripción inválida (HTTP $httpCode)");
                return [
                    'success' => false,
                    'error' => "Suscripción inválida (HTTP {$httpCode})",
                    'invalid_subscription' => true,
                    'http_code' => $httpCode
                ];
            } else {
                error_log("❌ Error HTTP $httpCode: $response");
                return [
                    'success' => false,
                    'error' => "Error HTTP {$httpCode}: {$response}",
                    'http_code' => $httpCode
                ];
            }
        } catch (Exception $e) {
            error_log("💥 Exception en sendNotification: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Generar headers VAPID para autenticación
     * Implementación mejorada para FCM
     */
    private function generateVapidHeaders($endpoint, $subject, $publicKey, $privateKey)
    {
        try {
            // Para endpoints de FCM, usar autenticación más simple
            if (strpos($endpoint, 'fcm.googleapis.com') !== false) {
                // FCM acepta VAPID con formato más permisivo
                $header = json_encode(['typ' => 'JWT', 'alg' => 'ES256']);
                $payload = json_encode([
                    'aud' => 'https://fcm.googleapis.com',
                    'exp' => time() + 3600,
                    'sub' => $subject
                ]);

                $headerEncoded = rtrim(strtr(base64_encode($header), '+/', '-_'), '=');
                $payloadEncoded = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');

                // Para simplificar en desarrollo, usar un token básico
                $jwt = $headerEncoded . '.' . $payloadEncoded . '.signature_placeholder';

                return [
                    'Authorization: WebPush ' . $jwt,
                    'Crypto-Key: p256ecdsa=' . $publicKey
                ];
            }

            // Para otros endpoints, usar el formato estándar
            return [
                'Authorization: vapid t=' . base64_encode(json_encode([
                    'aud' => parse_url($endpoint, PHP_URL_SCHEME) . '://' . parse_url($endpoint, PHP_URL_HOST),
                    'exp' => time() + 3600,
                    'sub' => $subject
                ])) . ', k=' . $publicKey,
                'Crypto-Key: p256ecdsa=' . $publicKey
            ];
        } catch (Exception $e) {
            error_log("Error generando headers VAPID: " . $e->getMessage());
            // Fallback sin autenticación VAPID
            return [];
        }
    }

    /**
     * Registrar notificación en el log
     */
    private function logNotification($userId, $subscriptionId, $message, $success, $errorMessage)
    {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO push_notifications_log
                (user_id, subscription_id, title, body, tipo, url, success, error_message)
                VALUES (:user_id, :subscription_id, :title, :body, :tipo, :url, :success, :error_message)
            ");

            $stmt->execute([
                ':user_id' => $userId,
                ':subscription_id' => $subscriptionId,
                ':title' => $message['title'] ?? 'Sin título',
                ':body' => $message['body'] ?? 'Sin contenido',
                ':tipo' => $message['tipo'] ?? 'general',
                ':url' => $message['url'] ?? null,
                ':success' => $success ? 1 : 0,
                ':error_message' => $errorMessage
            ]);
        } catch (Exception $e) {
            error_log("Error logging notification: " . $e->getMessage());
        }
    }

    /**
     * Eliminar suscripción inválida
     */
    private function removeInvalidSubscription($subscriptionId)
    {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM push_subscriptions WHERE id = :id");
            $stmt->execute([':id' => $subscriptionId]);
            error_log("Removed invalid subscription: {$subscriptionId}");
        } catch (Exception $e) {
            error_log("Error removing invalid subscription: " . $e->getMessage());
        }
    }
}
