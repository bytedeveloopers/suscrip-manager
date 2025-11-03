<?php

require_once __DIR__ . '/../config/database.php';

class ReportsService
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = getDbConnection();
    }

    /**
     * Obtener reporte de ingresos con filtros y agrupación
     *
     * @param array $filters Filtros: desde, hasta, app_id, cliente_id, group_by
     * @param int $page Página (solo para group_by=none)
     * @param int $limit Límite por página (solo para group_by=none)
     * @return array Datos del reporte y totales
     */
    public function getIngresos(array $filters, int $page = 1, int $limit = 20): array
    {
        $groupBy = $filters['group_by'] ?? 'none';
        $offset = ($page - 1) * $limit;

        // Obtener datos según agrupación
        switch ($groupBy) {
            case 'none':
                $data = $this->getDetailData($filters, $offset, $limit);
                $total = $this->getDetailCount($filters);
                break;

            case 'day':
                $data = $this->getDayGroupedData($filters);
                $total = count($data);
                break;

            case 'app':
                $data = $this->getAppGroupedData($filters);
                $total = count($data);
                break;

            case 'cliente':
                $data = $this->getClientGroupedData($filters);
                $total = count($data);
                break;

            default:
                throw new InvalidArgumentException("Tipo de agrupación no válido: {$groupBy}");
        }

        // Calcular totales
        $totales = $this->calculateTotals($filters);

        $result = [
            'filtros' => $filters,
            'data' => $data,
            'totales' => $totales
        ];

        // Agregar paginación solo para detalle
        if ($groupBy === 'none') {
            $result['page'] = $page;
            $result['limit'] = $limit;
            $result['total'] = $total;
        }

        return $result;
    }

    /**
     * Obtener datos detallados (group_by=none)
     */
    private function getDetailData(array $filters, int $offset, int $limit): array
    {
        $sql = "
            SELECT
                p.id as pago_id,
                p.payment_date as pagado_at,
                c.id as cliente_id,
                c.name as cliente_nombre,
                a.name as app,
                ac.email as correo,
                pd.months_paid as meses,
                pd.amount as monto,
                p.num_boleta,
                p.num_autorizacion
            FROM pagos p
            JOIN pago_detalle pd ON p.id = pd.pago_id
            JOIN cliente_suscripciones cs ON pd.cliente_suscripcion_id = cs.id
            JOIN clientes c ON p.cliente_id = c.id
            JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
            JOIN apps a ON ac.app_id = a.id
            WHERE p.owner_id = :owner_id
              AND p.payment_date BETWEEN :desde AND :hasta
        ";

        $params = [
            'owner_id' => $filters['owner_id'],
            'desde' => $filters['desde'] . ' 00:00:00',
            'hasta' => $filters['hasta'] . ' 23:59:59'
        ];

        // Agregar filtros opcionales
        if (!empty($filters['app_id'])) {
            $sql .= " AND a.id = :app_id";
            $params['app_id'] = $filters['app_id'];
        }

        if (!empty($filters['cliente_id'])) {
            $sql .= " AND c.id = :cliente_id";
            $params['cliente_id'] = $filters['cliente_id'];
        }

        $sql .= " ORDER BY p.payment_date DESC, p.id DESC LIMIT :limit OFFSET :offset";
        $params['limit'] = $limit;
        $params['offset'] = $offset;

        $stmt = $this->pdo->prepare($sql);

        // Bind de parámetros con tipos específicos
        foreach ($params as $key => $value) {
            $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue(":{$key}", $value, $type);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Contar registros detallados para paginación
     */
    private function getDetailCount(array $filters): int
    {
        $sql = "
            SELECT COUNT(pd.id)
            FROM pagos p
            JOIN pago_detalle pd ON p.id = pd.pago_id
            JOIN cliente_suscripciones cs ON pd.cliente_suscripcion_id = cs.id
            JOIN clientes c ON p.cliente_id = c.id
            JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
            JOIN apps a ON ac.app_id = a.id
            WHERE p.owner_id = :owner_id
              AND p.payment_date BETWEEN :desde AND :hasta
        ";

        $params = [
            'owner_id' => $filters['owner_id'],
            'desde' => $filters['desde'] . ' 00:00:00',
            'hasta' => $filters['hasta'] . ' 23:59:59'
        ];

        if (!empty($filters['app_id'])) {
            $sql .= " AND a.id = :app_id";
            $params['app_id'] = $filters['app_id'];
        }

        if (!empty($filters['cliente_id'])) {
            $sql .= " AND c.id = :cliente_id";
            $params['cliente_id'] = $filters['cliente_id'];
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Datos agrupados por día
     */
    private function getDayGroupedData(array $filters): array
    {
        $sql = "
            SELECT
                DATE(p.payment_date) as fecha,
                COUNT(pd.id) as registros,
                SUM(pd.amount) as monto_total
            FROM pagos p
            JOIN pago_detalle pd ON p.id = pd.pago_id
        ";

        // Agregar JOINs necesarios según filtros
        if (!empty($filters['app_id']) || !empty($filters['cliente_id'])) {
            $sql .= "
                JOIN cliente_suscripciones cs ON pd.cliente_suscripcion_id = cs.id
                JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
            ";

            if (!empty($filters['app_id'])) {
                $sql .= " JOIN apps a ON ac.app_id = a.id";
            }

            if (!empty($filters['cliente_id'])) {
                $sql .= " JOIN clientes c ON p.cliente_id = c.id";
            }
        }

        $sql .= "
            WHERE p.owner_id = :owner_id
              AND p.payment_date BETWEEN :desde AND :hasta
        ";

        $params = [
            'owner_id' => $filters['owner_id'],
            'desde' => $filters['desde'] . ' 00:00:00',
            'hasta' => $filters['hasta'] . ' 23:59:59'
        ];

        if (!empty($filters['app_id'])) {
            $sql .= " AND a.id = :app_id";
            $params['app_id'] = $filters['app_id'];
        }

        if (!empty($filters['cliente_id'])) {
            $sql .= " AND c.id = :cliente_id";
            $params['cliente_id'] = $filters['cliente_id'];
        }

        $sql .= " GROUP BY DATE(p.payment_date) ORDER BY fecha ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Datos agrupados por app
     */
    private function getAppGroupedData(array $filters): array
    {
        $sql = "
            SELECT
                a.name as app,
                COUNT(pd.id) as registros,
                SUM(pd.amount) as monto_total
            FROM pagos p
            JOIN pago_detalle pd ON p.id = pd.pago_id
            JOIN cliente_suscripciones cs ON pd.cliente_suscripcion_id = cs.id
            JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
            JOIN apps a ON ac.app_id = a.id
        ";

        if (!empty($filters['cliente_id'])) {
            $sql .= " JOIN clientes c ON p.cliente_id = c.id";
        }

        $sql .= "
            WHERE p.owner_id = :owner_id
              AND p.payment_date BETWEEN :desde AND :hasta
        ";

        $params = [
            'owner_id' => $filters['owner_id'],
            'desde' => $filters['desde'] . ' 00:00:00',
            'hasta' => $filters['hasta'] . ' 23:59:59'
        ];

        if (!empty($filters['app_id'])) {
            $sql .= " AND a.id = :app_id";
            $params['app_id'] = $filters['app_id'];
        }

        if (!empty($filters['cliente_id'])) {
            $sql .= " AND c.id = :cliente_id";
            $params['cliente_id'] = $filters['cliente_id'];
        }

        $sql .= " GROUP BY a.id, a.name ORDER BY monto_total DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Datos agrupados por cliente
     */
    private function getClientGroupedData(array $filters): array
    {
        $sql = "
            SELECT
                c.id as cliente_id,
                c.name as cliente_nombre,
                COUNT(pd.id) as registros,
                SUM(pd.amount) as monto_total
            FROM pagos p
            JOIN pago_detalle pd ON p.id = pd.pago_id
            JOIN cliente_suscripciones cs ON pd.cliente_suscripcion_id = cs.id
            JOIN clientes c ON p.cliente_id = c.id
        ";

        if (!empty($filters['app_id'])) {
            $sql .= "
                JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
                JOIN apps a ON ac.app_id = a.id
            ";
        }

        $sql .= "
            WHERE p.owner_id = :owner_id
              AND p.payment_date BETWEEN :desde AND :hasta
        ";

        $params = [
            'owner_id' => $filters['owner_id'],
            'desde' => $filters['desde'] . ' 00:00:00',
            'hasta' => $filters['hasta'] . ' 23:59:59'
        ];

        if (!empty($filters['app_id'])) {
            $sql .= " AND a.id = :app_id";
            $params['app_id'] = $filters['app_id'];
        }

        if (!empty($filters['cliente_id'])) {
            $sql .= " AND c.id = :cliente_id";
            $params['cliente_id'] = $filters['cliente_id'];
        }

        $sql .= " GROUP BY c.id, c.name ORDER BY monto_total DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Calcular totales generales
     */
    private function calculateTotals(array $filters): array
    {
        $sql = "
            SELECT
                COUNT(pd.id) as registros,
                SUM(pd.amount) as monto_total
            FROM pagos p
            JOIN pago_detalle pd ON p.id = pd.pago_id
        ";

        if (!empty($filters['app_id']) || !empty($filters['cliente_id'])) {
            $sql .= "
                JOIN cliente_suscripciones cs ON pd.cliente_suscripcion_id = cs.id
            ";

            if (!empty($filters['app_id'])) {
                $sql .= "
                    JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
                    JOIN apps a ON ac.app_id = a.id
                ";
            }

            if (!empty($filters['cliente_id'])) {
                $sql .= " JOIN clientes c ON p.cliente_id = c.id";
            }
        }

        $sql .= "
            WHERE p.owner_id = :owner_id
              AND p.payment_date BETWEEN :desde AND :hasta
        ";

        $params = [
            'owner_id' => $filters['owner_id'],
            'desde' => $filters['desde'] . ' 00:00:00',
            'hasta' => $filters['hasta'] . ' 23:59:59'
        ];

        if (!empty($filters['app_id'])) {
            $sql .= " AND a.id = :app_id";
            $params['app_id'] = $filters['app_id'];
        }

        if (!empty($filters['cliente_id'])) {
            $sql .= " AND c.id = :cliente_id";
            $params['cliente_id'] = $filters['cliente_id'];
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'registros' => (int)$result['registros'],
            'monto_total' => (float)$result['monto_total']
        ];
    }
}
