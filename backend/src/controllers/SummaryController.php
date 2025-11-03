<?php

require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Dates.php';
require_once __DIR__ . '/../config/database.php';

class SummaryController
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = getDbConnection();
    }

    public function getSummary()
    {
        try {
            // La autenticación ya se maneja en el middleware
            // Para desarrollo, usar owner_id = 1
            $owner_id = 1;

            // Obtener fecha actual en timezone de Guatemala
            $hoy = Dates::getCurrentDate();
            $maniana = Dates::addDays($hoy, 1);
            $hoy_plus_7 = Dates::addDays($hoy, 7);

            // Parámetros opcionales de query
            $desde = $_GET['desde'] ?? null;
            $hasta = $_GET['hasta'] ?? null;

            // Si se proporcionan parámetros, usar esos rangos (para futuras funcionalidades)
            if ($desde && $hasta) {
                // Por ahora, ignorar estos parámetros y usar lógica relativa a HOY
                // Se pueden implementar más adelante si se necesita funcionalidad de rangos personalizados
            }

            // Obtener datos de cobros
            $cobrar_hoy = $this->getCobrarHoy($owner_id, $hoy);
            $proximos_7_dias = $this->getProximos7Dias($owner_id, $maniana, $hoy_plus_7);
            $atrasados = $this->getAtrasados($owner_id, $hoy);

            // Obtener datos de cuentas por pagar
            $cuentas_por_pagar = $this->getCuentasPorPagar($owner_id, $hoy, $maniana, $hoy_plus_7);

            // Calcular KPIs
            $kpis = $this->calculateKPIs($cobrar_hoy, $proximos_7_dias, $atrasados, $cuentas_por_pagar);

            $response = [
                'tz' => 'America/Guatemala',
                'hoy' => $hoy,
                'cobrar_hoy' => $cobrar_hoy,
                'proximos_7_dias' => $proximos_7_dias,
                'atrasados' => $atrasados,
                'cuentas_por_pagar' => $cuentas_por_pagar,
                'kpis' => $kpis
            ];

            return Response::success($response);
        } catch (Exception $e) {
            error_log("Error in getSummary: " . $e->getMessage());
            return Response::error("Error interno del servidor", 500);
        }
    }

    private function getCobrarHoy($owner_id, $hoy)
    {
        $sql = "
            SELECT
                c.id as cliente_id,
                c.name as cliente_nombre,
                a.name as app,
                ac.email as correo,
                cs.id as subscription_id,
                cs.next_payment_date as proximo_pago,
                cs.monthly_price as precio_cliente
            FROM cliente_suscripciones cs
            JOIN clientes c ON cs.cliente_id = c.id
            JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
            JOIN apps a ON ac.app_id = a.id
            WHERE cs.owner_id = :owner_id
              AND cs.is_active = 1
              AND c.is_active = 1
              AND cs.next_payment_date = :hoy
            ORDER BY cs.next_payment_date, c.name
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':owner_id', $owner_id);
        $stmt->bindParam(':hoy', $hoy);
        $stmt->execute();

        return $this->formatSubscriptionResults($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    private function getProximos7Dias($owner_id, $maniana, $hoy_plus_7)
    {
        $sql = "
            SELECT
                c.id as cliente_id,
                c.name as cliente_nombre,
                a.name as app,
                ac.email as correo,
                cs.id as subscription_id,
                cs.next_payment_date as proximo_pago,
                cs.monthly_price as precio_cliente
            FROM cliente_suscripciones cs
            JOIN clientes c ON cs.cliente_id = c.id
            JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
            JOIN apps a ON ac.app_id = a.id
            WHERE cs.owner_id = :owner_id
              AND cs.is_active = 1
              AND c.is_active = 1
              AND cs.next_payment_date BETWEEN :maniana AND :hoy_plus_7
            ORDER BY cs.next_payment_date, c.name
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':owner_id', $owner_id);
        $stmt->bindParam(':maniana', $maniana);
        $stmt->bindParam(':hoy_plus_7', $hoy_plus_7);
        $stmt->execute();

        return $this->formatSubscriptionResults($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    private function getAtrasados($owner_id, $hoy)
    {
        $sql = "
            SELECT
                c.id as cliente_id,
                c.name as cliente_nombre,
                a.name as app,
                ac.email as correo,
                cs.id as subscription_id,
                cs.next_payment_date as proximo_pago,
                cs.monthly_price as precio_cliente,
                DATEDIFF(:hoy, cs.next_payment_date) as dias_atraso
            FROM cliente_suscripciones cs
            JOIN clientes c ON cs.cliente_id = c.id
            JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
            JOIN apps a ON ac.app_id = a.id
            WHERE cs.owner_id = :owner_id
              AND cs.is_active = 1
              AND c.is_active = 1
              AND cs.next_payment_date < :hoy
            ORDER BY cs.next_payment_date ASC, c.name
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':owner_id', $owner_id);
        $stmt->bindParam(':hoy', $hoy);
        $stmt->execute();

        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->formatSubscriptionResults($results, true);
    }

    private function getCuentasPorPagar($owner_id, $hoy, $maniana, $hoy_plus_7)
    {
        // Cuentas para hoy
        $hoy_cuentas = $this->getCuentasForDate($owner_id, $hoy, $hoy);

        // Cuentas próximos 7 días
        $proximos_cuentas = $this->getCuentasForDate($owner_id, $maniana, $hoy_plus_7);

        // Cuentas atrasadas
        $atrasadas_cuentas = $this->getCuentasAtrasadas($owner_id, $hoy);

        return [
            'hoy' => $hoy_cuentas,
            'proximos_7_dias' => $proximos_cuentas,
            'atrasadas' => $atrasadas_cuentas
        ];
    }

    private function getCuentasForDate($owner_id, $fecha_desde, $fecha_hasta)
    {
        $sql = "
            SELECT
                ac.id as account_id,
                a.name as app,
                ac.email as correo,
                ac.next_payment_date as proximo_pago,
                CASE
                    WHEN ac.billing_cycle = 'anual' THEN ROUND(ac.monthly_cost / 12, 2)
                    ELSE ac.monthly_cost
                END as costo_mensual
            FROM app_cuentas ac
            JOIN apps a ON ac.app_id = a.id
            WHERE ac.owner_id = :owner_id
              AND ac.is_active = 1
              AND ac.next_payment_date BETWEEN :fecha_desde AND :fecha_hasta
            ORDER BY ac.next_payment_date, a.name
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':owner_id', $owner_id);
        $stmt->bindParam(':fecha_desde', $fecha_desde);
        $stmt->bindParam(':fecha_hasta', $fecha_hasta);
        $stmt->execute();

        return $this->formatAccountResults($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    private function getCuentasAtrasadas($owner_id, $hoy)
    {
        $sql = "
            SELECT
                ac.id as account_id,
                a.name as app,
                ac.email as correo,
                ac.next_payment_date as proximo_pago,
                CASE
                    WHEN ac.billing_cycle = 'anual' THEN ROUND(ac.monthly_cost / 12, 2)
                    ELSE ac.monthly_cost
                END as costo_mensual,
                DATEDIFF(:hoy, ac.next_payment_date) as dias_atraso
            FROM app_cuentas ac
            JOIN apps a ON ac.app_id = a.id
            WHERE ac.owner_id = :owner_id
              AND ac.is_active = 1
              AND ac.next_payment_date < :hoy
            ORDER BY ac.next_payment_date ASC, a.name
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':owner_id', $owner_id);
        $stmt->bindParam(':hoy', $hoy);
        $stmt->execute();

        return $this->formatAccountResults($stmt->fetchAll(PDO::FETCH_ASSOC), true);
    }

    private function formatSubscriptionResults($results, $includeAtraso = false)
    {
        return array_map(function ($row) use ($includeAtraso) {
            $formatted = [
                'cliente_id' => (int)$row['cliente_id'],
                'cliente_nombre' => $row['cliente_nombre'],
                'app' => $row['app'],
                'correo' => $row['correo'],
                'subscription_id' => (int)$row['subscription_id'],
                'proximo_pago' => $row['proximo_pago'],
                'precio_cliente' => (float)$row['precio_cliente']
            ];

            if ($includeAtraso && isset($row['dias_atraso'])) {
                $formatted['dias_atraso'] = (int)$row['dias_atraso'];
            }

            return $formatted;
        }, $results);
    }

    private function formatAccountResults($results, $includeAtraso = false)
    {
        return array_map(function ($row) use ($includeAtraso) {
            $formatted = [
                'account_id' => (int)$row['account_id'],
                'app' => $row['app'],
                'correo' => $row['correo'],
                'proximo_pago' => $row['proximo_pago'],
                'costo_mensual' => (float)$row['costo_mensual']
            ];

            if ($includeAtraso && isset($row['dias_atraso'])) {
                $formatted['dias_atraso'] = (int)$row['dias_atraso'];
            }

            return $formatted;
        }, $results);
    }

    private function calculateKPIs($cobrar_hoy, $proximos_7_dias, $atrasados, $cuentas_por_pagar)
    {
        return [
            'total_cobrar_hoy' => $this->sumPrecioCliente($cobrar_hoy),
            'total_prox_7' => $this->sumPrecioCliente($proximos_7_dias),
            'total_atrasados' => $this->sumPrecioCliente($atrasados),
            'cuentas_pagar_hoy' => $this->sumCostoMensual($cuentas_por_pagar['hoy']),
            'cuentas_pagar_prox_7' => $this->sumCostoMensual($cuentas_por_pagar['proximos_7_dias']),
            'cuentas_pagar_atrasadas' => $this->sumCostoMensual($cuentas_por_pagar['atrasadas'])
        ];
    }

    private function sumPrecioCliente($items)
    {
        return array_reduce($items, function ($sum, $item) {
            return $sum + $item['precio_cliente'];
        }, 0.0);
    }

    private function sumCostoMensual($items)
    {
        return array_reduce($items, function ($sum, $item) {
            return $sum + $item['costo_mensual'];
        }, 0.0);
    }
}
