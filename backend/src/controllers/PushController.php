<?php

require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/PushNotificationService.php';

class PushController
{
    private $pdo;
    private $pushService;

    public function __construct()
    {
        $this->pdo = getDbConnection();
        $this->pushService = new PushNotificationService();
    }

    /**
     * Suscribir usuario a notificaciones push
     * POST /api/push/subscribe
     */
    public function subscribe($userId)
    {
        try {
            error_log("📥 PushController::subscribe - User ID: " . $userId);

            $input = json_decode(file_get_contents('php://input'), true);
            error_log("📥 Input data: " . json_encode($input));

            if (!$input || !isset($input['endpoint'])) {
                error_log("❌ Datos de suscripción inválidos");
                http_response_code(400);
                echo json_encode(['error' => 'Datos de suscripción inválidos']);
                return;
            }

            // Validar estructura de suscripción
            $subscription = [
                'endpoint' => $input['endpoint'],
                'keys' => [
                    'p256dh' => $input['keys']['p256dh'] ?? null,
                    'auth' => $input['keys']['auth'] ?? null
                ]
            ];

            if (!$subscription['keys']['p256dh'] || !$subscription['keys']['auth']) {
                error_log("❌ Claves de suscripción faltantes: " . json_encode($subscription['keys']));
                http_response_code(400);
                echo json_encode(['error' => 'Claves de suscripción faltantes']);
                return;
            }

            error_log("✅ Datos de suscripción válidos para user " . $userId);

            // Verificar si ya existe una suscripción para este usuario y endpoint
            $stmt = $this->pdo->prepare("
                SELECT id FROM push_subscriptions
                WHERE user_id = :user_id AND endpoint = :endpoint
            ");
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':endpoint', $subscription['endpoint']);
            $stmt->execute();

            if ($stmt->fetch()) {
                // Ya existe, actualizar
                $stmt = $this->pdo->prepare("
                    UPDATE push_subscriptions
                    SET p256dh_key = :p256dh, auth_key = :auth, updated_at = NOW()
                    WHERE user_id = :user_id AND endpoint = :endpoint
                ");
            } else {
                // Nueva suscripción
                $stmt = $this->pdo->prepare("
                    INSERT INTO push_subscriptions
                    (user_id, endpoint, p256dh_key, auth_key, created_at, updated_at)
                    VALUES (:user_id, :endpoint, :p256dh, :auth, NOW(), NOW())
                ");
            }

            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':endpoint', $subscription['endpoint']);
            $stmt->bindParam(':p256dh', $subscription['keys']['p256dh']);
            $stmt->bindParam(':auth', $subscription['keys']['auth']);

            if ($stmt->execute()) {
                error_log("✅ Suscripción guardada exitosamente para user " . $userId);
                Response::success([
                    'message' => 'Suscripción guardada exitosamente',
                    'user_id' => $userId
                ]);
            } else {
                error_log("❌ Error ejecutando SQL: " . print_r($stmt->errorInfo(), true));
                throw new Exception('Error guardando suscripción en base de datos');
            }
        } catch (Exception $e) {
            error_log("Error en subscribe push: " . $e->getMessage());
            Response::error('Error interno del servidor', 500);
        }
    }

    /**
     * Desuscribir usuario de notificaciones push
     * POST /api/push/unsubscribe
     */
    public function unsubscribe($userId)
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);

            if (!$input || !isset($input['endpoint'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Endpoint requerido']);
                return;
            }

            $stmt = $this->pdo->prepare("
                DELETE FROM push_subscriptions
                WHERE user_id = :user_id AND endpoint = :endpoint
            ");
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':endpoint', $input['endpoint']);

            if ($stmt->execute()) {
                Response::success([
                    'message' => 'Suscripción eliminada exitosamente',
                    'deleted_rows' => $stmt->rowCount()
                ]);
            } else {
                throw new Exception('Error eliminando suscripción');
            }
        } catch (Exception $e) {
            error_log("Error en unsubscribe push: " . $e->getMessage());
            Response::error('Error interno del servidor', 500);
        }
    }

    /**
     * Obtener estado de suscripciones del usuario
     * GET /api/push
     */
    public function getStatus($userId)
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as count,
                       MAX(created_at) as last_subscription,
                       MAX(updated_at) as last_activity
                FROM push_subscriptions
                WHERE user_id = :user_id
            ");
            $stmt->bindParam(':user_id', $userId);
            $stmt->execute();

            $status = $stmt->fetch(PDO::FETCH_ASSOC);

            Response::success([
                'user_id' => $userId,
                'subscriptions_count' => (int)$status['count'],
                'is_subscribed' => (int)$status['count'] > 0,
                'last_subscription' => $status['last_subscription'],
                'last_activity' => $status['last_activity']
            ]);
        } catch (Exception $e) {
            error_log("Error en getStatus push: " . $e->getMessage());
            Response::error('Error interno del servidor', 500);
        }
    }

    /**
     * Enviar notificación de prueba
     * POST /api/push/test
     */
    public function sendTest($userId)
    {
        try {
            $message = [
                'title' => '🧪 Notificación de Prueba',
                'body' => 'Las notificaciones push están funcionando correctamente',
                'tipo' => 'test',
                'url' => '/dashboard',
                'timestamp' => time()
            ];

            $result = $this->pushService->sendToUser($userId, $message);

            if ($result['success']) {
                Response::success([
                    'message' => 'Notificación de prueba enviada',
                    'sent_to' => $result['sent_count'],
                    'total_subscriptions' => $result['total_count']
                ]);
            } else {
                Response::error('Error enviando notificación de prueba: ' . $result['error'], 500);
            }
        } catch (Exception $e) {
            error_log("Error en sendTest push: " . $e->getMessage());
            Response::error('Error interno del servidor', 500);
        }
    }

    /**
     * Enviar notificación a usuario específico
     * POST /api/push/send/{user_id}
     */
    public function sendToUser($targetUserId)
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);

            if (!$input || !isset($input['message'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Mensaje requerido']);
                return;
            }

            $message = $input['message'];

            // Validar campos requeridos del mensaje
            if (!isset($message['title']) || !isset($message['body'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Título y cuerpo del mensaje son requeridos']);
                return;
            }

            $result = $this->pushService->sendToUser($targetUserId, $message);

            if ($result['success']) {
                Response::success([
                    'message' => 'Notificación enviada exitosamente',
                    'target_user_id' => $targetUserId,
                    'sent_to' => $result['sent_count'],
                    'total_subscriptions' => $result['total_count']
                ]);
            } else {
                Response::error('Error enviando notificación: ' . $result['error'], 500);
            }
        } catch (Exception $e) {
            error_log("Error en sendToUser push: " . $e->getMessage());
            Response::error('Error interno del servidor', 500);
        }
    }

    /**
     * Listar todas las suscripciones (solo admin)
     * GET /api/push/subscriptions
     */
    public function listSubscriptions()
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT ps.id, ps.user_id, ps.endpoint, ps.created_at, ps.updated_at,
                       u.email as user_email, u.name as user_name
                FROM push_subscriptions ps
                LEFT JOIN users u ON ps.user_id = u.id
                ORDER BY ps.created_at DESC
            ");
            $stmt->execute();

            $subscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

            Response::success([
                'subscriptions' => $subscriptions,
                'total' => count($subscriptions)
            ]);
        } catch (Exception $e) {
            error_log("Error en listSubscriptions push: " . $e->getMessage());
            Response::error('Error interno del servidor', 500);
        }
    }

    /**
     * Eliminar suscripción específica (solo admin)
     * DELETE /api/push/{subscription_id}
     */
    public function deleteSubscription($subscriptionId)
    {
        try {
            $stmt = $this->pdo->prepare("
                DELETE FROM push_subscriptions WHERE id = :id
            ");
            $stmt->bindParam(':id', $subscriptionId);

            if ($stmt->execute()) {
                Response::success([
                    'message' => 'Suscripción eliminada exitosamente',
                    'subscription_id' => $subscriptionId,
                    'deleted_rows' => $stmt->rowCount()
                ]);
            } else {
                Response::error('Suscripción no encontrada', 404);
            }
        } catch (Exception $e) {
            error_log("Error en deleteSubscription push: " . $e->getMessage());
            Response::error('Error interno del servidor', 500);
        }
    }
}
