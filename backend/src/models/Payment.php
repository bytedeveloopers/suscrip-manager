<?php

require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Dates.php';

class Payment
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Obtener pagos del usuario con filtros y paginación
     */
    public function getAllByOwner(
        int $ownerId,
        ?int $clienteId = null,
        ?string $desde = null,
        ?string $hasta = null,
        int $page = 1,
        int $limit = 20
    ): array {
        $offset = ($page - 1) * $limit;

        // Construir WHERE con filtros
        $whereConditions = ['p.owner_id = ?'];
        $params = [$ownerId];

        if ($clienteId) {
            $whereConditions[] = 'p.cliente_id = ?';
            $params[] = $clienteId;
        }

        if ($desde) {
            $whereConditions[] = 'DATE(p.pagado_at) >= ?';
            $params[] = $desde;
        }

        if ($hasta) {
            $whereConditions[] = 'DATE(p.pagado_at) <= ?';
            $params[] = $hasta;
        }

        $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);

        // Query principal con datos del cliente
        $sql = "
            SELECT
                p.*,
                c.name as cliente_nombre
            FROM pagos p
            INNER JOIN clientes c ON p.cliente_id = c.id AND c.owner_id = p.owner_id
            {$whereClause}
            ORDER BY p.pagado_at DESC
            LIMIT ? OFFSET ?
        ";

        $params[] = $limit;
        $params[] = $offset;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Obtener detalles de cada pago
        foreach ($payments as &$payment) {
            $payment['detalle'] = $this->getPaymentDetails($payment['id']);
        }

        // Obtener total para paginación
        $totalSql = "
            SELECT COUNT(*)
            FROM pagos p
            INNER JOIN clientes c ON p.cliente_id = c.id AND c.owner_id = p.owner_id
            {$whereClause}
        ";
        $totalParams = array_slice($params, 0, -2); // Remover limit y offset
        $totalStmt = $this->pdo->prepare($totalSql);
        $totalStmt->execute($totalParams);
        $total = $totalStmt->fetchColumn();

        return [
            'data' => $payments,
            'page' => $page,
            'limit' => $limit,
            'total' => (int)$total,
            'pages' => (int)ceil($total / $limit)
        ];
    }

    /**
     * Obtener detalles de un pago específico
     */
    private function getPaymentDetails(int $paymentId): array
    {
        $sql = "
            SELECT
                pd.*,
                cs.app_cuenta_id,
                ac.app_name as app_nombre
            FROM pago_detalle pd
            INNER JOIN cliente_suscripciones cs ON pd.subscription_id = cs.id
            INNER JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
            WHERE pd.pago_id = ?
            ORDER BY pd.id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$paymentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Crear un nuevo pago con transacción
     */
    public function create(array $data): array
    {
        // Validar datos
        $this->validatePaymentData($data);

        // Verificar que cliente y suscripciones existen
        $this->validateClientAndSubscriptions($data['owner_id'], $data['cliente_id'], $data['items']);

        // Verificar duplicados de boleta y autorización
        $this->checkDuplicates($data['owner_id'], $data['num_boleta'] ?? null, $data['num_autorizacion'] ?? null);

        // Calcular totales
        $montoTotal = array_sum(array_column($data['items'], 'monto'));
        $mesesPagados = array_sum(array_column($data['items'], 'meses'));

        try {
            $this->pdo->beginTransaction();

            // Insertar pago principal
            $paymentSql = "
                INSERT INTO pagos (
                    owner_id, cliente_id, monto_total, meses_pagados,
                    num_boleta, num_autorizacion, nota, pagado_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ";

            $stmt = $this->pdo->prepare($paymentSql);
            $stmt->execute([
                $data['owner_id'],
                $data['cliente_id'],
                $montoTotal,
                $mesesPagados,
                $data['num_boleta'] ?? null,
                $data['num_autorizacion'] ?? null,
                $data['nota'] ?? null
            ]);

            $paymentId = $this->pdo->lastInsertId();

            // Insertar detalles del pago
            $detailSql = "
                INSERT INTO pago_detalle (pago_id, subscription_id, meses, monto)
                VALUES (?, ?, ?, ?)
            ";

            $detailStmt = $this->pdo->prepare($detailSql);

            foreach ($data['items'] as $item) {
                $detailStmt->execute([
                    $paymentId,
                    $item['subscription_id'],
                    $item['meses'],
                    $item['monto']
                ]);
            }

            // Actualizar fechas de próximo pago de cada suscripción
            $this->updateNextPaymentDates($data['items']);

            $this->pdo->commit();

            // Obtener el cliente para la respuesta
            $clienteStmt = $this->pdo->prepare('SELECT name FROM clientes WHERE id = ? AND owner_id = ?');
            $clienteStmt->execute([$data['cliente_id'], $data['owner_id']]);
            $clienteNombre = $clienteStmt->fetchColumn();

            return [
                'id' => (int)$paymentId,
                'cliente_id' => $data['cliente_id'],
                'cliente_nombre' => $clienteNombre,
                'monto_total' => $montoTotal,
                'meses_pagados' => $mesesPagados,
                'num_boleta' => $data['num_boleta'] ?? null,
                'num_autorizacion' => $data['num_autorizacion'] ?? null,
                'pagado_at' => date('Y-m-d\TH:i:s\Z')
            ];
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Validar datos del pago
     */
    private function validatePaymentData(array $data): void
    {
        $errors = [];

        if (empty($data['cliente_id'])) {
            $errors['cliente_id'] = 'El ID del cliente es requerido';
        }

        if (empty($data['items']) || !is_array($data['items'])) {
            $errors['items'] = 'Debe incluir al menos una suscripción';
        } else {
            foreach ($data['items'] as $index => $item) {
                if (empty($item['subscription_id'])) {
                    $errors["items.{$index}.subscription_id"] = 'El ID de la suscripción es requerido';
                }

                if (!isset($item['meses']) || $item['meses'] < 1) {
                    $errors["items.{$index}.meses"] = 'Los meses deben ser mayor o igual a 1';
                }

                if (!isset($item['monto']) || $item['monto'] < 0) {
                    $errors["items.{$index}.monto"] = 'El monto debe ser mayor o igual a 0';
                }
            }
        }

        if (!empty($errors)) {
            $exception = new Exception('Errores de validación');
            $exception->errors = $errors;
            throw $exception;
        }
    }

    /**
     * Verificar que cliente y suscripciones existen y pertenecen al usuario
     */
    private function validateClientAndSubscriptions(int $ownerId, int $clienteId, array $items): void
    {
        // Verificar cliente
        $clientStmt = $this->pdo->prepare('SELECT id FROM clientes WHERE id = ? AND owner_id = ?');
        $clientStmt->execute([$clienteId, $ownerId]);

        if (!$clientStmt->fetchColumn()) {
            throw new Exception('Cliente no encontrado');
        }

        // Verificar cada suscripción
        $subscriptionIds = array_column($items, 'subscription_id');
        $placeholders = str_repeat('?,', count($subscriptionIds) - 1) . '?';

        $subscriptionSql = "
            SELECT cs.id
            FROM cliente_suscripciones cs
            WHERE cs.id IN ($placeholders)
            AND cs.cliente_id = ?
            AND cs.owner_id = ?
            AND cs.is_active = 1
        ";

        $params = array_merge($subscriptionIds, [$clienteId, $ownerId]);
        $subscriptionStmt = $this->pdo->prepare($subscriptionSql);
        $subscriptionStmt->execute($params);

        $foundSubscriptions = $subscriptionStmt->fetchAll(PDO::FETCH_COLUMN);

        if (count($foundSubscriptions) !== count($subscriptionIds)) {
            throw new Exception('Una o más suscripciones no fueron encontradas o no están activas');
        }
    }

    /**
     * Verificar duplicados de boleta y autorización
     */
    private function checkDuplicates(int $ownerId, ?string $numBoleta, ?string $numAutorizacion): void
    {
        if ($numBoleta) {
            $boletaStmt = $this->pdo->prepare('SELECT id FROM pagos WHERE owner_id = ? AND num_boleta = ?');
            $boletaStmt->execute([$ownerId, $numBoleta]);

            if ($boletaStmt->fetchColumn()) {
                $exception = new Exception('El número de boleta ya existe');
                $exception->code = 'DUPLICATE_BOLETA';
                throw $exception;
            }
        }

        if ($numAutorizacion) {
            $authStmt = $this->pdo->prepare('SELECT id FROM pagos WHERE owner_id = ? AND num_autorizacion = ?');
            $authStmt->execute([$ownerId, $numAutorizacion]);

            if ($authStmt->fetchColumn()) {
                $exception = new Exception('El número de autorización ya existe');
                $exception->code = 'DUPLICATE_AUTORIZACION';
                throw $exception;
            }
        }
    }

    /**
     * Actualizar fechas de próximo pago según ciclo y meses pagados
     */
    private function updateNextPaymentDates(array $items): void
    {
        foreach ($items as $item) {
            // Obtener datos de la suscripción
            $subscriptionSql = "
                SELECT cs.next_payment_date, ac.pricing_model
                FROM cliente_suscripciones cs
                INNER JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
                WHERE cs.id = ?
            ";

            $stmt = $this->pdo->prepare($subscriptionSql);
            $stmt->execute([$item['subscription_id']]);
            $subscription = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($subscription) {
                $newDate = Dates::calculateNextPayment(
                    $subscription['next_payment_date'],
                    $item['meses'],
                    $subscription['pricing_model']
                );

                // Actualizar la fecha
                $updateStmt = $this->pdo->prepare('
                    UPDATE cliente_suscripciones
                    SET next_payment_date = ?, updated_at = NOW()
                    WHERE id = ?
                ');
                $updateStmt->execute([$newDate, $item['subscription_id']]);
            }
        }
    }
}
