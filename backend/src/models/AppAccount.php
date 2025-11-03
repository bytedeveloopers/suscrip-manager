<?php

class AppAccount
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // Obtener todas las cuentas del owner con info de la app
    public function getAllByOwner(int $ownerId, int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;

        $sql = "
            SELECT
                aa.id, aa.owner_id, aa.app_id, aa.correo,
                aa.costo_ciclo, aa.ciclo, aa.capacidad,
                aa.proximo_pago, aa.estado, aa.created_at,
                a.name as app_name, a.icon_url as app_icon
            FROM app_cuentas aa
            JOIN apps a ON aa.app_id = a.id
            WHERE aa.owner_id = ?
            ORDER BY aa.created_at DESC
            LIMIT ? OFFSET ?
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$ownerId, $limit, $offset]);
        $accounts = $stmt->fetchAll();

        // Obtener total para paginación
        $totalSql = "SELECT COUNT(*) FROM app_cuentas WHERE owner_id = ?";
        $totalStmt = $this->pdo->prepare($totalSql);
        $totalStmt->execute([$ownerId]);
        $total = $totalStmt->fetchColumn();

        return [
            'accounts' => $accounts,
            'total' => (int)$total,
            'page' => $page,
            'limit' => $limit
        ];
    }

    // Crear nueva cuenta con validaciones PAR 1
    public function create(array $data): array
    {
        // Validar campos requeridos
        $required = ['owner_id', 'app_id', 'correo', 'costo_ciclo', 'ciclo', 'capacidad', 'proximo_pago'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new Exception("Campo requerido: {$field}", 400);
            }
        }

        // Validar ciclo
        if (!in_array($data['ciclo'], ['mensual', 'anual'])) {
            throw new Exception("INVALID_CYCLE", 400);
        }

        // Validar capacidad
        if ($data['capacidad'] < 1) {
            throw new Exception("INVALID_CAPACITY", 400);
        }

        // Verificar unicidad (owner_id, app_id, correo)
        if ($this->existsEmailForOwnerApp($data['owner_id'], $data['app_id'], $data['correo'])) {
            throw new Exception("ACCOUNT_DUPLICATE_EMAIL", 400);
        }

        // Insertar nueva cuenta
        $sql = "
            INSERT INTO app_cuentas
            (owner_id, app_id, correo, costo_ciclo, ciclo, capacidad, proximo_pago, estado)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ";

        $estado = $data['estado'] ?? 'activa';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $data['owner_id'],
            $data['app_id'],
            $data['correo'],
            $data['costo_ciclo'],
            $data['ciclo'],
            $data['capacidad'],
            $data['proximo_pago'],
            $estado
        ]);

        $accountId = $this->pdo->lastInsertId();
        return $this->getById($accountId, $data['owner_id']);
    }

    // Actualizar cuenta existente
    public function update(int $id, int $ownerId, array $data): array
    {
        $account = $this->getById($id, $ownerId);
        if (!$account) {
            throw new Exception("NOT_FOUND", 404);
        }

        $updateFields = [];
        $params = [];

        // Campos actualizables
        $allowedFields = ['correo', 'costo_ciclo', 'ciclo', 'capacidad', 'proximo_pago', 'estado'];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                // Validaciones específicas
                if ($field === 'ciclo' && !in_array($data[$field], ['mensual', 'anual'])) {
                    throw new Exception("INVALID_CYCLE", 400);
                }
                if ($field === 'capacidad' && $data[$field] < 1) {
                    throw new Exception("INVALID_CAPACITY", 400);
                }
                if ($field === 'estado' && !in_array($data[$field], ['activa', 'pausada'])) {
                    throw new Exception("INVALID_STATUS", 400);
                }

                // Verificar unicidad de correo si se está cambiando
                if ($field === 'correo' && $data['correo'] !== $account['correo']) {
                    if ($this->existsEmailForOwnerApp($ownerId, $account['app_id'], $data['correo'], $id)) {
                        throw new Exception("ACCOUNT_DUPLICATE_EMAIL", 400);
                    }
                }

                $updateFields[] = "{$field} = ?";
                $params[] = $data[$field];
            }
        }

        if (empty($updateFields)) {
            return $account; // No hay nada que actualizar
        }

        $sql = "UPDATE app_cuentas SET " . implode(', ', $updateFields) . " WHERE id = ? AND owner_id = ?";
        $params[] = $id;
        $params[] = $ownerId;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $this->getById($id, $ownerId);
    }

    // Eliminar cuenta
    public function delete(int $id, int $ownerId): bool
    {
        $sql = "DELETE FROM app_cuentas WHERE id = ? AND owner_id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id, $ownerId]);

        return $stmt->rowCount() > 0;
    }

    // Obtener cuenta por ID y owner
    public function getById(int $id, int $ownerId): ?array
    {
        $sql = "
            SELECT
                aa.*, a.name as app_name, a.icon_url as app_icon
            FROM app_cuentas aa
            JOIN apps a ON aa.app_id = a.id
            WHERE aa.id = ? AND aa.owner_id = ?
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id, $ownerId]);
        $result = $stmt->fetch();

        return $result ?: null;
    }

    // Verificar si existe email para owner+app (excluir ID opcional para updates)
    private function existsEmailForOwnerApp(int $ownerId, int $appId, string $correo, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM app_cuentas WHERE owner_id = ? AND app_id = ? AND correo = ?";
        $params = [$ownerId, $appId, $correo];

        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchColumn() > 0;
    }
}
