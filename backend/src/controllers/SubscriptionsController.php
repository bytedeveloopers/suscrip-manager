<?php

require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../models/ClientSubscription.php';
require_once __DIR__ . '/../config/session.php';

class SubscriptionsController
{
    private $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../config/database.php';
        $this->pdo = getDbConnection();
    }

    // POST /api/subscriptions - Crear nueva suscripción
    public function create(): void
    {
        $user = requireAuth();
        $model = new ClientSubscription($this->pdo);

        // Obtener datos JSON
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);

        if (!$data) {
            Response::error('Datos JSON faltantes o inválidos', 'MISSING_DATA', 400);
            return;
        }

        try {
            $ownerId = getCurrentUserId();
            $data['owner_id'] = $ownerId;
            $subscription = $model->create($data);

            Response::success([
                'subscription' => $subscription,
                'message' => 'Suscripción creada exitosamente'
            ], 201);
        } catch (Exception $e) {
            $this->handleException($e);
        }
    }

    // PATCH /api/subscriptions/:id - Actualizar suscripción
    public function update(int $id): void
    {
        $user = requireAuth();
        $model = new ClientSubscription($this->pdo);

        // Obtener datos JSON
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);

        if (!$data) {
            Response::error('Datos JSON faltantes o inválidos', 'MISSING_DATA', 400);
            return;
        }

        try {
            $ownerId = getCurrentUserId();
            $subscription = $model->update($id, $ownerId, $data);

            Response::success([
                'subscription' => $subscription,
                'message' => 'Suscripción actualizada exitosamente'
            ]);
        } catch (Exception $e) {
            $this->handleException($e);
        }
    }

    // DELETE /api/subscriptions/:id - Eliminar suscripción
    public function delete(int $id): void
    {
        $user = requireAuth();
        $model = new ClientSubscription($this->pdo);

        try {
            $ownerId = getCurrentUserId();
            $deleted = $model->delete($id, $ownerId);

            if ($deleted) {
                Response::success([], 204);
            } else {
                Response::error('Suscripción no encontrada', 'SUBSCRIPTION_NOT_FOUND', 404);
            }
        } catch (Exception $e) {
            $this->handleException($e);
        }
    }

    // GET /api/clients/:clientId/subscriptions - Obtener suscripciones de un cliente
    public function getByClientId(int $clientId): void
    {
        $user = requireAuth();
        $model = new ClientSubscription($this->pdo);

        try {
            $ownerId = getCurrentUserId();
            $subscriptions = $model->getByClientId($clientId, $ownerId);

            Response::success([
                'subscriptions' => $subscriptions
            ]);
        } catch (Exception $e) {
            error_log("Error en getByClientId subscriptions: " . $e->getMessage());
            Response::error('Error al obtener suscripciones', 'DATABASE_ERROR', 500);
        }
    }

    // Manejo centralizado de excepciones
    private function handleException(Exception $e): void
    {
        $message = $e->getMessage();

        switch ($message) {
            case 'VALIDATION_ERROR':
                Response::error('Datos inválidos', 'VALIDATION_ERROR', 422, [
                    'errors' => $e->errors ?? []
                ]);
                break;

            case 'DUPLICATE_SUBSCRIPTION':
                Response::error('Cliente ya tiene suscripción a esta cuenta', 'DUPLICATE_SUBSCRIPTION', 409);
                break;

            case 'CAPACITY_EXCEEDED':
                Response::error('Capacidad de la cuenta superada', 'CAPACITY_EXCEEDED', 422);
                break;

            case 'CLIENT_NOT_FOUND':
                Response::error('Cliente no encontrado', 'CLIENT_NOT_FOUND', 404);
                break;

            case 'ACCOUNT_NOT_FOUND':
                Response::error('Cuenta no encontrada', 'ACCOUNT_NOT_FOUND', 404);
                break;

            case 'ACCOUNT_INACTIVE':
                Response::error('La cuenta debe estar activa', 'ACCOUNT_INACTIVE', 422, [
                    'errors' => $e->errors ?? []
                ]);
                break;

            case 'SUBSCRIPTION_NOT_FOUND':
                Response::error('Suscripción no encontrada', 'SUBSCRIPTION_NOT_FOUND', 404);
                break;

            default:
                error_log("Error no manejado en SubscriptionsController: " . $message);
                Response::error('Error interno del servidor', 'INTERNAL_ERROR', 500);
        }
    }
}
