<?php

require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../config/session.php';

class PaymentsController
{
    private PDO $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../config/database.php';
        $this->pdo = getDbConnection();
    }

    // GET /api/payments - Listar pagos con filtros
    public function getAll(): void
    {
        $user = requireAuth();
        $model = new Payment($this->pdo);

        // Parámetros de filtro
        $clienteId = isset($_GET['cliente_id']) ? (int)$_GET['cliente_id'] : null;
        $desde = $_GET['desde'] ?? null;
        $hasta = $_GET['hasta'] ?? null;
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));

        try {
            $ownerId = getCurrentUserId();
            $result = $model->getAllByOwner($ownerId, $clienteId, $desde, $hasta, $page, $limit);
            Response::success($result);
        } catch (Exception $e) {
            error_log("Error en getAll payments: " . $e->getMessage());
            Response::error('Error al obtener pagos', 'DATABASE_ERROR', 500);
        }
    }

    // POST /api/payments - Crear nuevo pago
    public function create(): void
    {
        $user = requireAuth();
        $model = new Payment($this->pdo);

        // Obtener datos del request
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);

        if (!$data) {
            Response::error('Datos JSON faltantes o inválidos', 'MISSING_DATA', 400);
            return;
        }

        try {
            $ownerId = getCurrentUserId();
            $data['owner_id'] = $ownerId;

            $payment = $model->create($data);

            Response::success([
                'id' => $payment['id'],
                'cliente_id' => $payment['cliente_id'],
                'cliente_nombre' => $payment['cliente_nombre'],
                'monto_total' => $payment['monto_total'],
                'meses_pagados' => $payment['meses_pagados'],
                'num_boleta' => $payment['num_boleta'],
                'num_autorizacion' => $payment['num_autorizacion'],
                'pagado_at' => $payment['pagado_at'],
                'message' => 'Pago registrado exitosamente. Se actualizaron ' . count($data['items']) . ' suscripciones.'
            ], 201);
        } catch (Exception $e) {
            $this->handleException($e);
        }
    }

    /**
     * Manejo centralizado de excepciones
     */
    private function handleException(Exception $e): void
    {
        error_log("Error en PaymentsController: " . $e->getMessage());

        // Errores específicos de duplicados
        if (isset($e->code)) {
            if ($e->code === 'DUPLICATE_BOLETA') {
                Response::error(
                    'El número de boleta ya existe para este usuario',
                    'DUPLICATE_BOLETA',
                    409,
                    ['field' => 'num_boleta']
                );
                return;
            }

            if ($e->code === 'DUPLICATE_AUTORIZACION') {
                Response::error(
                    'El número de autorización ya existe para este usuario',
                    'DUPLICATE_AUTORIZACION',
                    409,
                    ['field' => 'num_autorizacion']
                );
                return;
            }
        }

        // Errores de validación
        if (isset($e->errors)) {
            Response::error(
                'Errores de validación en los datos enviados',
                'VALIDATION_ERROR',
                422,
                ['details' => $e->errors]
            );
            return;
        }

        // Errores de cliente o suscripción no encontrada
        if (
            strpos($e->getMessage(), 'no encontrado') !== false ||
            strpos($e->getMessage(), 'no fueron encontradas') !== false
        ) {
            Response::error(
                'Cliente o una de las suscripciones no fue encontrada',
                'CLIENT_OR_SUBSCRIPTION_NOT_FOUND',
                404
            );
            return;
        }

        // Error genérico
        Response::error('Error interno del servidor', 'INTERNAL_ERROR', 500);
    }
}
