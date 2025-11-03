<?php

class ClientSubscription
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // Crear nueva suscripción
    public function create(array $data): array
    {
        $this->validateSubscriptionData($data, false);

        // Verificar que cliente y cuenta existen y pertenecen al owner
        $this->validateOwnership($data['owner_id'], $data['cliente_id'], $data['app_cuenta_id']);

        // Verificar unicidad (owner_id, cliente_id, app_cuenta_id)
        if ($this->existsSubscription($data['owner_id'], $data['cliente_id'], $data['app_cuenta_id'])) {
            throw new Exception("DUPLICATE_SUBSCRIPTION", 409);
        }

        // Verificar capacidad de la cuenta
        $this->validateAccountCapacity($data['app_cuenta_id'], $data['owner_id']);

        $sql = "
            INSERT INTO cliente_suscripciones
            (owner_id, cliente_id, app_cuenta_id, monthly_price, start_date, next_payment_date, is_active)
            VALUES (?, ?, ?, ?, CURDATE(), ?, ?)
        ";

        $is_active = $data['is_active'] ?? true;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $data['owner_id'],
            $data['cliente_id'],
            $data['app_cuenta_id'],
            $data['precio_cliente'],
            $data['proximo_pago'],
            $is_active
        ]);

        $subscriptionId = $this->pdo->lastInsertId();
        return $this->getById($subscriptionId, $data['owner_id']);
    }

    // Actualizar suscripción existente
    public function update(int $id, int $ownerId, array $data): array
    {
        $subscription = $this->getById($id, $ownerId);
        if (!$subscription) {
            throw new Exception("SUBSCRIPTION_NOT_FOUND", 404);
        }

        $this->validateSubscriptionData($data, true);

        $updateFields = [];
        $params = [];

        // Si se cambia app_cuenta_id, validar
        if (isset($data['app_cuenta_id']) && $data['app_cuenta_id'] != $subscription['app_cuenta_id']) {
            // Verificar ownership de la nueva cuenta
            $this->validateAccountOwnership($ownerId, $data['app_cuenta_id']);

            // Verificar unicidad con la nueva cuenta
            if ($this->existsSubscription($ownerId, $subscription['cliente_id'], $data['app_cuenta_id'], $id)) {
                throw new Exception("DUPLICATE_SUBSCRIPTION", 409);
            }

            // Verificar capacidad de la nueva cuenta
            $this->validateAccountCapacity($data['app_cuenta_id'], $ownerId);
        }

        $allowedFields = ['app_cuenta_id', 'precio_cliente' => 'monthly_price', 'ciclo', 'proximo_pago' => 'next_payment_date', 'estado', 'is_active'];

        foreach ($allowedFields as $inputField => $dbField) {
            // Manejar casos donde la key es numérica (sin mapeo)
            if (is_numeric($inputField)) {
                $inputField = $dbField;
            }

            if (array_key_exists($inputField, $data)) {
                $updateFields[] = "{$dbField} = ?";
                $params[] = $data[$inputField];
            }
        }

        if (empty($updateFields)) {
            return $subscription;
        }

        $updateFields[] = 'updated_at = CURRENT_TIMESTAMP';
        $sql = "UPDATE cliente_suscripciones SET " . implode(', ', $updateFields) . " WHERE id = ? AND owner_id = ?";
        $params[] = $id;
        $params[] = $ownerId;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $this->getById($id, $ownerId);
    }

    // Eliminar suscripción
    public function delete(int $id, int $ownerId): bool
    {
        $sql = "DELETE FROM cliente_suscripciones WHERE id = ? AND owner_id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id, $ownerId]);

        return $stmt->rowCount() > 0;
    }

    // Obtener suscripción por ID
    public function getById(int $id, int $ownerId): ?array
    {
        $sql = "
            SELECT
                cs.*,
                c.name as cliente_name,
                c.email as cliente_email,
                a.name as app_name,
                ac.correo as cuenta_correo,
                ac.capacidad as cuenta_capacidad
            FROM cliente_suscripciones cs
            JOIN clientes c ON cs.cliente_id = c.id
            JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
            JOIN apps a ON ac.app_id = a.id
            WHERE cs.id = ? AND cs.owner_id = ?
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id, $ownerId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    // Obtener suscripciones de un cliente
    public function getByClientId(int $clientId, int $ownerId): array
    {
        $sql = "
            SELECT
                cs.*,
                a.name as app_name,
                ac.correo as cuenta_correo,
                ac.capacidad as cuenta_capacidad
            FROM cliente_suscripciones cs
            JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
            JOIN apps a ON ac.app_id = a.id
            WHERE cs.cliente_id = ? AND cs.owner_id = ?
            ORDER BY cs.created_at DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$clientId, $ownerId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Validar datos de suscripción
    private function validateSubscriptionData(array $data, bool $isUpdate = false): void
    {
        $errors = [];

        // Cliente ID requerido en creación
        if (!$isUpdate && empty($data['cliente_id'])) {
            $errors['cliente_id'] = 'Cliente es requerido';
        }

        // Cuenta ID requerida en creación
        if (!$isUpdate && empty($data['app_cuenta_id'])) {
            $errors['app_cuenta_id'] = 'Cuenta es requerida';
        }

        // Precio cliente >= 0
        if (isset($data['precio_cliente'])) {
            if (!is_numeric($data['precio_cliente']) || $data['precio_cliente'] < 0) {
                $errors['precio_cliente'] = 'Precio debe ser mayor o igual a 0';
            }
        } elseif (!$isUpdate) {
            $errors['precio_cliente'] = 'Precio es requerido';
        }

        // Ciclo válido
        if (isset($data['ciclo']) && !in_array($data['ciclo'], ['mensual', 'anual'])) {
            $errors['ciclo'] = 'Ciclo debe ser mensual o anual';
        }

        // Próximo pago fecha válida
        if (isset($data['proximo_pago'])) {
            $date = DateTime::createFromFormat('Y-m-d', $data['proximo_pago']);
            if (!$date || $date->format('Y-m-d') !== $data['proximo_pago']) {
                $errors['proximo_pago'] = 'Formato de fecha inválido (YYYY-MM-DD)';
            }
        } elseif (!$isUpdate) {
            $errors['proximo_pago'] = 'Próximo pago es requerido';
        }

        // Estado válido
        if (isset($data['estado']) && !in_array($data['estado'], ['al_dia', 'vencido', 'gracia'])) {
            $errors['estado'] = 'Estado debe ser al_dia, vencido o gracia';
        }

        if (!empty($errors)) {
            $exception = new Exception("VALIDATION_ERROR", 422);
            $exception->errors = $errors;
            throw $exception;
        }
    }

    // Validar ownership de cliente y cuenta
    private function validateOwnership(int $ownerId, int $clientId, int $accountId): void
    {
        // Verificar cliente
        $clientSql = "SELECT COUNT(*) FROM clientes WHERE id = ? AND owner_id = ?";
        $clientStmt = $this->pdo->prepare($clientSql);
        $clientStmt->execute([$clientId, $ownerId]);

        if ($clientStmt->fetchColumn() == 0) {
            throw new Exception("CLIENT_NOT_FOUND", 404);
        }

        // Verificar cuenta
        $this->validateAccountOwnership($ownerId, $accountId);
    }

    // Validar ownership de cuenta y que esté activa
    private function validateAccountOwnership(int $ownerId, int $accountId): void
    {
        $accountSql = "SELECT estado FROM app_cuentas WHERE id = ? AND owner_id = ?";
        $accountStmt = $this->pdo->prepare($accountSql);
        $accountStmt->execute([$accountId, $ownerId]);

        $estado = $accountStmt->fetchColumn();
        if ($estado === false) {
            throw new Exception("ACCOUNT_NOT_FOUND", 404);
        }

        if ($estado !== 'activa') {
            $exception = new Exception("ACCOUNT_INACTIVE", 422);
            $exception->errors = ['app_cuenta_id' => 'La cuenta debe estar activa'];
            throw $exception;
        }
    }

    // Verificar si existe suscripción
    private function existsSubscription(int $ownerId, int $clientId, int $accountId, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM cliente_suscripciones WHERE owner_id = ? AND cliente_id = ? AND app_cuenta_id = ?";
        $params = [$ownerId, $clientId, $accountId];

        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchColumn() > 0;
    }

    // Validar capacidad de la cuenta
    private function validateAccountCapacity(int $accountId, int $ownerId): void
    {
        $sql = "
            SELECT
                ac.capacidad,
                COUNT(cs.id) as ocupados
            FROM app_cuentas ac
            LEFT JOIN cliente_suscripciones cs ON ac.id = cs.app_cuenta_id AND cs.is_active = 1
            WHERE ac.id = ? AND ac.owner_id = ?
            GROUP BY ac.id, ac.capacidad
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$accountId, $ownerId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result) {
            throw new Exception("ACCOUNT_NOT_FOUND", 404);
        }

        if ($result['ocupados'] >= $result['capacidad']) {
            throw new Exception("CAPACITY_EXCEEDED", 422);
        }
    }
}
