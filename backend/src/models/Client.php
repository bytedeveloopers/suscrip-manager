<?php

class Client
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // Obtener todos los clientes del owner con búsqueda y paginación
    public function getAllByOwner(int $ownerId, string $search = '', int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;

        // Construir WHERE con búsqueda
        $whereConditions = ['c.owner_id = ?'];
        $params = [$ownerId];

        if (!empty($search)) {
            $whereConditions[] = '(c.name LIKE ? OR c.email LIKE ? OR c.phone LIKE ?)';
            $searchTerm = "%{$search}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);

        // Query principal con datos de suscripciones
        $sql = "
            SELECT
                c.*,
                COUNT(cs.id) as suscripciones_activas
            FROM clientes c
            LEFT JOIN cliente_suscripciones cs ON c.id = cs.cliente_id AND cs.owner_id = c.owner_id AND cs.is_active = 1
            {$whereClause}
            GROUP BY c.id
            ORDER BY c.created_at DESC
            LIMIT ? OFFSET ?
        ";

        $params[] = $limit;
        $params[] = $offset;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Obtener total para paginación
        $totalSql = "
            SELECT COUNT(DISTINCT c.id)
            FROM clientes c
            {$whereClause}
        ";
        $totalParams = array_slice($params, 0, -2); // Remover limit y offset
        $totalStmt = $this->pdo->prepare($totalSql);
        $totalStmt->execute($totalParams);
        $total = $totalStmt->fetchColumn();

        return [
            'data' => $clients,
            'page' => $page,
            'limit' => $limit,
            'total' => (int)$total,
            'pages' => ceil($total / $limit)
        ];
    }

    // Crear nuevo cliente
    public function create(array $data): array
    {
        $this->validateClientData($data, false);

        $sql = "
            INSERT INTO clientes (owner_id, name, email, phone, is_active)
            VALUES (?, ?, ?, ?, ?)
        ";

        $is_active = $data['is_active'] ?? true;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $data['owner_id'],
            $data['name'],
            $data['email'] ?? null,
            $data['phone'] ?? null,
            $is_active
        ]);

        $clientId = $this->pdo->lastInsertId();
        return $this->getById($clientId, $data['owner_id']);
    }

    // Actualizar cliente existente
    public function update(int $id, int $ownerId, array $data): array
    {
        $client = $this->getById($id, $ownerId);
        if (!$client) {
            throw new Exception("CLIENT_NOT_FOUND", 404);
        }

        $this->validateClientData($data, true);

        $updateFields = [];
        $params = [];

        $allowedFields = ['name', 'email', 'phone', 'is_active'];

        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $data)) {
                $updateFields[] = "{$field} = ?";
                $params[] = $data[$field];
            }
        }

        if (empty($updateFields)) {
            return $client; // No hay nada que actualizar
        }

        $updateFields[] = 'updated_at = CURRENT_TIMESTAMP';
        $sql = "UPDATE clientes SET " . implode(', ', $updateFields) . " WHERE id = ? AND owner_id = ?";
        $params[] = $id;
        $params[] = $ownerId;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $this->getById($id, $ownerId);
    }

    // Eliminar cliente (solo si no tiene suscripciones activas)
    public function delete(int $id, int $ownerId): bool
    {
        // Verificar que el cliente existe
        $client = $this->getById($id, $ownerId);
        if (!$client) {
            throw new Exception("CLIENT_NOT_FOUND", 404);
        }

        // Verificar que no tiene suscripciones activas
        $subscriptionsCount = $this->getActiveSubscriptionsCount($id, $ownerId);
        if ($subscriptionsCount > 0) {
            throw new Exception("CLIENT_HAS_SUBSCRIPTIONS", 409);
        }

        $sql = "DELETE FROM clientes WHERE id = ? AND owner_id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id, $ownerId]);

        return $stmt->rowCount() > 0;
    }

    // Obtener cliente por ID y owner
    public function getById(int $id, int $ownerId): ?array
    {
        $sql = "
            SELECT
                c.*,
                COUNT(cs.id) as suscripciones_count,
                MIN(CASE WHEN cs.is_active = 1 THEN cs.next_payment_date END) as proximo_pago
            FROM clientes c
            LEFT JOIN cliente_suscripciones cs ON c.id = cs.cliente_id AND cs.owner_id = c.owner_id
            WHERE c.id = ? AND c.owner_id = ?
            GROUP BY c.id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id, $ownerId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    // Validar datos del cliente
    private function validateClientData(array $data, bool $isUpdate = false): void
    {
        $errors = [];

        // Nombre requerido en creación, opcional en actualización
        if (!$isUpdate && empty($data['name'])) {
            $errors['name'] = 'Nombre es requerido';
        } elseif (isset($data['name']) && strlen(trim($data['name'])) < 2) {
            $errors['name'] = 'Nombre debe tener al menos 2 caracteres';
        }

        // Email formato válido si está presente
        if (isset($data['email']) && !empty($data['email'])) {
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Formato de email inválido';
            }
        }

        // is_active debe ser boolean
        if (isset($data['is_active']) && !is_bool($data['is_active'])) {
            $errors['is_active'] = 'Estado debe ser verdadero o falso';
        }

        if (!empty($errors)) {
            $exception = new Exception("VALIDATION_ERROR", 422);
            $exception->errors = $errors;
            throw $exception;
        }
    }

    // Contar suscripciones activas del cliente
    private function getActiveSubscriptionsCount(int $clientId, int $ownerId): int
    {
        $sql = "
            SELECT COUNT(*)
            FROM cliente_suscripciones
            WHERE cliente_id = ? AND owner_id = ? AND is_active = 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$clientId, $ownerId]);

        return (int)$stmt->fetchColumn();
    }
}
