<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/Dates.php';
require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/PushNotificationService.php';
require_once __DIR__ . '/EmailService.php';

class DailyJob
{
    private PDO $pdo;
    private PushNotificationService $pushService;
    private EmailService $emailService;

    public function __construct()
    {
        $this->pdo = getDbConnection();
        $this->pushService = new PushNotificationService();
        $this->emailService = new EmailService();
    }

    /**
     * Ejecutar job diario para todos los owners
     */
    public function runAllOwners(DateTimeImmutable $today): array
    {
        $startTime = microtime(true);
        $result = [
            'date' => Dates::toDateString($today),
            'owners' => 0,
            'suscripciones_actualizadas' => 0,
            'alerts' => 0,
            'emails_enviados' => 0,
            'emails_diarios_enviados' => 0,
            'notificaciones_enviadas' => 0,
            'already_ran' => false,
            'success' => true
        ];

        try {
            // Verificar si ya se ejecutó hoy para scope 'all'
            if ($this->isAlreadyRun($today, 'all') && !$this->isForceMode()) {
                $result['already_ran'] = true;
                $result['message'] = 'Job already ran today';
                $result['last_run'] = $this->getLastRunTime($today, 'all');
                $result['execution_time'] = '0s';
                return $result;
            }

            // Registrar inicio de ejecución
            $runId = $this->startRun($today, 'all');

            // Obtener todos los owners
            $owners = $this->getAllOwners();
            $result['owners'] = count($owners);

            foreach ($owners as $ownerId) {
                $ownerResult = $this->runOwner($ownerId, $today);
                $result['suscripciones_actualizadas'] += $ownerResult['suscripciones_actualizadas'];
                $result['alerts'] += $ownerResult['alerts_creadas'];
                $result['emails_enviados'] += $ownerResult['email_enviado'] ? 1 : 0;
                $result['emails_diarios_enviados'] += $ownerResult['email_diario_enviado'] ? 1 : 0;
                $result['notificaciones_enviadas'] += $ownerResult['notificaciones_enviadas'];
            }

            // Finalizar ejecución
            $this->finishRun($runId, $result);
        } catch (Exception $e) {
            $result['success'] = false;
            $result['error'] = $e->getMessage();

            if (isset($runId)) {
                $this->finishRun($runId, $result);
            }
        }

        $result['execution_time'] = round(microtime(true) - $startTime, 2) . 's';
        return $result;
    }

    /**
     * Ejecutar job diario para un owner específico
     */
    public function runOwner(int $ownerId, DateTimeImmutable $today): array
    {
        $result = [
            'owner_id' => $ownerId,
            'suscripciones_actualizadas' => 0,
            'alerts_creadas' => 0,
            'email_enviado' => false,
            'email_diario_enviado' => false,
            'notificaciones_enviadas' => 0
        ];

        // 1. Clasificar y actualizar estados de suscripciones
        $result['suscripciones_actualizadas'] = $this->updateSubscriptionStates($ownerId, $today);

        // 2. Generar alertas de rentabilidad
        $profitAlerts = $this->computeProfitAlerts($ownerId);
        $result['alerts_creadas'] += $profitAlerts;

        // 3. Generar alertas de capacidad
        $capacityAlerts = $this->computeCapacityAlerts($ownerId);
        $result['alerts_creadas'] += $capacityAlerts;

        // 4. Enviar notificaciones push
        $result['notificaciones_enviadas'] = $this->sendPushNotifications($ownerId, $today);

        // 5. Enviar email diario con resumen de cobros y cuentas
        $result['email_diario_enviado'] = $this->sendDailyEmailSummary($ownerId, $today);

        // 6. Enviar email resumen tradicional (opcional, para compatibilidad)
        $result['email_enviado'] = $this->sendDailySummary($ownerId, $today);

        return $result;
    }

    /**
     * Actualizar estados de suscripciones según fechas
     */
    private function updateSubscriptionStates(int $ownerId, DateTimeImmutable $today): int
    {
        $todayStr = Dates::toDateString($today);
        $count = 0;

        try {
            $this->pdo->beginTransaction();

            // Por ahora, simplemente contar suscripciones que se procesarían
            // Nota: La tabla cliente_suscripciones no tiene campo 'estado'
            // Esto se implementará cuando se agregue el campo a la base de datos

            // Contar suscripciones vencidas (next_payment_date < HOY)
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) FROM cliente_suscripciones
                WHERE owner_id = :owner_id
                  AND next_payment_date < :today
                  AND is_active = 1
            ");
            $stmt->execute([
                'owner_id' => $ownerId,
                'today' => $todayStr
            ]);
            $vencidas = $stmt->fetchColumn();
            $count += $vencidas;

            // Contar suscripciones al día (next_payment_date >= HOY)
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) FROM cliente_suscripciones
                WHERE owner_id = :owner_id
                  AND next_payment_date >= :today
                  AND is_active = 1
            ");
            $stmt->execute([
                'owner_id' => $ownerId,
                'today' => $todayStr
            ]);
            $alDia = $stmt->fetchColumn();
            $count += $alDia;

            // Log para debug
            error_log("Owner $ownerId: $vencidas vencidas, $alDia al día");
            $this->pdo->commit();
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return $count;
    }

    /**
     * Generar alertas de rentabilidad (PAR 5)
     */
    private function computeProfitAlerts(int $ownerId): int
    {
        $alertsCreated = 0;
        $today = date('Y-m-d');

        // Obtener cuentas en pérdida (margen < 0)
        $stmt = $this->pdo->prepare("
            SELECT
                ac.id,
                ac.correo,
                a.name as app_name,
                ac.costo_ciclo,
                ac.capacidad,
                ac.costo_ciclo / GREATEST(ac.capacidad, 1) as costo_por_seat,
                AVG(cs.monthly_price) as precio_promedio
            FROM app_cuentas ac
            JOIN apps a ON ac.app_id = a.id
            LEFT JOIN cliente_suscripciones cs ON ac.id = cs.app_cuenta_id AND cs.is_active = 1
            WHERE ac.owner_id = :owner_id
              AND ac.estado = 'activa'
              AND ac.costo_ciclo > 0
            GROUP BY ac.id
            HAVING (AVG(cs.monthly_price) - costo_por_seat) < 0
        ");
        $stmt->execute(['owner_id' => $ownerId]);
        $cuentasEnPerdida = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($cuentasEnPerdida as $cuenta) {
            $margen = $cuenta['precio_promedio'] - $cuenta['costo_por_seat'];
            $message = sprintf(
                "Cuenta %s (%s) en pérdida: Margen Q%.2f (Costo: Q%.2f, Precio: Q%.2f)",
                $cuenta['correo'],
                $cuenta['app_name'],
                $margen,
                $cuenta['costo_por_seat'],
                $cuenta['precio_promedio']
            );

            if ($this->createAlert($ownerId, 'LOSS', $cuenta['id'], $message)) {
                $alertsCreated++;
            }
        }

        // Obtener cuentas con breakeven > capacidad (imposible rentar)
        $stmt = $this->pdo->prepare("
            SELECT
                ac.id,
                ac.correo,
                a.name as app_name,
                ac.capacidad,
                ac.costo_ciclo / NULLIF(AVG(cs.monthly_price), 0) as seats_breakeven
            FROM app_cuentas ac
            JOIN apps a ON ac.app_id = a.id
            LEFT JOIN cliente_suscripciones cs ON ac.id = cs.app_cuenta_id AND cs.is_active = 1
            WHERE ac.owner_id = :owner_id
              AND ac.estado = 'activa'
              AND ac.costo_ciclo > 0
              AND ac.capacidad > 0
            GROUP BY ac.id
            HAVING seats_breakeven > ac.capacidad
        ");
        $stmt->execute(['owner_id' => $ownerId]);
        $cuentasImposibles = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($cuentasImposibles as $cuenta) {
            $message = sprintf(
                "Cuenta %s (%s) imposible de rentar: Breakeven %.1f seats > Capacidad %d seats",
                $cuenta['correo'],
                $cuenta['app_name'],
                $cuenta['seats_breakeven'],
                $cuenta['capacidad']
            );

            if ($this->createAlert($ownerId, 'LOSS', $cuenta['id'], $message)) {
                $alertsCreated++;
            }
        }

        return $alertsCreated;
    }

    /**
     * Generar alertas de capacidad al límite
     */
    private function computeCapacityAlerts(int $ownerId): int
    {
        $alertsCreated = 0;

        // Obtener cuentas con capacidad al límite
        $stmt = $this->pdo->prepare("
            SELECT
                ac.id,
                ac.correo,
                a.name as app_name,
                (SELECT COUNT(*) FROM cliente_suscripciones WHERE app_cuenta_id = ac.id AND is_active = 1) as seats_ocupados,
                ac.capacidad
            FROM app_cuentas ac
            JOIN apps a ON ac.app_id = a.id
            WHERE ac.owner_id = :owner_id
              AND ac.estado = 'activa'
              AND ac.capacidad > 0
            HAVING seats_ocupados >= ac.capacidad
        ");
        $stmt->execute(['owner_id' => $ownerId]);
        $cuentasLimite = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($cuentasLimite as $cuenta) {
            $message = sprintf(
                "Cuenta %s (%s) al límite: %d/%d seats ocupados",
                $cuenta['correo'],
                $cuenta['app_name'],
                $cuenta['seats_ocupados'],
                $cuenta['capacidad']
            );

            if ($this->createAlert($ownerId, 'CAPACITY', $cuenta['id'], $message)) {
                $alertsCreated++;
            }
        }

        return $alertsCreated;
    }

    /**
     * Crear alerta si no existe una igual hoy
     */
    private function createAlert(int $ownerId, string $type, int $refId, string $message): bool
    {
        // Verificar si ya existe alerta del mismo tipo y ref_id hoy
        $stmt = $this->pdo->prepare("
            SELECT id FROM alerts
            WHERE owner_id = :owner_id
              AND type = :type
              AND ref_id = :ref_id
              AND DATE(created_at) = CURDATE()
        ");
        $stmt->execute([
            'owner_id' => $ownerId,
            'type' => $type,
            'ref_id' => $refId
        ]);

        if ($stmt->fetch()) {
            return false; // Ya existe
        }

        // Crear nueva alerta
        $stmt = $this->pdo->prepare("
            INSERT INTO alerts (owner_id, type, ref_id, message, created_at)
            VALUES (:owner_id, :type, :ref_id, :message, NOW())
        ");

        return $stmt->execute([
            'owner_id' => $ownerId,
            'type' => $type,
            'ref_id' => $refId,
            'message' => $message
        ]);
    }

    /**
     * Enviar email resumen diario (opcional)
     */
    private function sendDailySummary(int $ownerId, DateTimeImmutable $today): bool
    {
        // Verificar si SMTP está configurado
        if (empty($_ENV['SMTP_HOST']) || empty($_ENV['SMTP_USER'])) {
            return false; // SMTP no configurado, no es error
        }

        try {
            // Obtener resumen de datos para el owner
            $summary = $this->getDailySummaryData($ownerId, $today);

            // Obtener email del owner
            $stmt = $this->pdo->prepare("SELECT email FROM users WHERE id = :id");
            $stmt->execute(['id' => $ownerId]);
            $ownerEmail = $stmt->fetchColumn();

            if (!$ownerEmail) {
                return false;
            }

            // Generar contenido del email
            $subject = "Resumen Diario - " . Dates::toDateString($today);
            $body = $this->generateEmailBody($summary);

            // TODO: Implementar envío real de email con PHPMailer
            // Por ahora solo simular el envío
            error_log("Email simulado enviado a {$ownerEmail}: {$subject}");

            return true;
        } catch (Exception $e) {
            error_log("Error enviando email diario: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtener datos resumen para email
     */
    public function getDailySummaryData(int $ownerId, DateTimeImmutable $today): array
    {
        $todayStr = Dates::toDateString($today);
        $range = Dates::rangeNext7($today);
        $fromStr = Dates::toDateString($range['from']);
        $toStr = Dates::toDateString($range['to']);

        // Cobros hoy
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as count, COALESCE(SUM(cs.monthly_price), 0) as total
            FROM cliente_suscripciones cs
            WHERE cs.owner_id = :owner_id
              AND cs.next_payment_date = :today
              AND cs.is_active = 1
        ");
        $stmt->execute(['owner_id' => $ownerId, 'today' => $todayStr]);
        $cobroHoy = $stmt->fetch(PDO::FETCH_ASSOC);

        // Próximos 7 días
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as count, COALESCE(SUM(cs.monthly_price), 0) as total
            FROM cliente_suscripciones cs
            WHERE cs.owner_id = :owner_id
              AND cs.next_payment_date BETWEEN :from AND :to
              AND cs.is_active = 1
        ");
        $stmt->execute(['owner_id' => $ownerId, 'from' => $fromStr, 'to' => $toStr]);
        $proximos7 = $stmt->fetch(PDO::FETCH_ASSOC);

        // Atrasados
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as count, COALESCE(SUM(cs.monthly_price), 0) as total
            FROM cliente_suscripciones cs
            WHERE cs.owner_id = :owner_id
              AND cs.next_payment_date < :today
              AND cs.is_active = 1
        ");
        $stmt->execute(['owner_id' => $ownerId, 'today' => $todayStr]);
        $atrasados = $stmt->fetch(PDO::FETCH_ASSOC);

        // Alertas del día
        $stmt = $this->pdo->prepare("
            SELECT type, COUNT(*) as count
            FROM alerts
            WHERE owner_id = :owner_id
              AND DATE(created_at) = :today
            GROUP BY type
        ");
        $stmt->execute(['owner_id' => $ownerId, 'today' => $todayStr]);
        $alertas = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        return [
            'cobrar_hoy' => $cobroHoy,
            'proximos_7' => $proximos7,
            'atrasados' => $atrasados,
            'alertas' => $alertas
        ];
    }

    /**
     * Generar cuerpo del email
     */
    private function generateEmailBody(array $summary): string
    {
        $html = "<h2>Resumen Diario</h2>";

        $html .= "<h3>Cobros</h3>";
        $html .= "<ul>";
        $html .= "<li>Hoy: {$summary['cobrar_hoy']['count']} clientes - Q" . number_format($summary['cobrar_hoy']['total'], 2) . "</li>";
        $html .= "<li>Próximos 7 días: {$summary['proximos_7']['count']} clientes - Q" . number_format($summary['proximos_7']['total'], 2) . "</li>";
        $html .= "<li>Atrasados: {$summary['atrasados']['count']} clientes - Q" . number_format($summary['atrasados']['total'], 2) . "</li>";
        $html .= "</ul>";

        if (!empty($summary['alertas'])) {
            $html .= "<h3>Alertas Generadas</h3>";
            $html .= "<ul>";
            foreach ($summary['alertas'] as $type => $count) {
                $html .= "<li>{$type}: {$count} alertas</li>";
            }
            $html .= "</ul>";
        }

        return $html;
    }

    /**
     * Verificar si el job ya se ejecutó hoy
     */
    private function isAlreadyRun(DateTimeImmutable $today, string $scope): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT id FROM cron_runs
            WHERE run_date = :date AND owner_scope = :scope
        ");
        $stmt->execute([
            'date' => Dates::toDateString($today),
            'scope' => $scope
        ]);

        return $stmt->fetch() !== false;
    }

    /**
     * Obtener hora de la última ejecución
     */
    private function getLastRunTime(DateTimeImmutable $today, string $scope): ?string
    {
        $stmt = $this->pdo->prepare("
            SELECT started_at FROM cron_runs
            WHERE run_date = :date AND owner_scope = :scope
            ORDER BY started_at DESC LIMIT 1
        ");
        $stmt->execute([
            'date' => Dates::toDateString($today),
            'scope' => $scope
        ]);

        return $stmt->fetchColumn() ?: null;
    }

    /**
     * Registrar inicio de ejecución
     */
    private function startRun(DateTimeImmutable $today, string $scope): int
    {
        $startedAt = Dates::toDateTimeString(Dates::todayGT());
        $dateStr = Dates::toDateString($today);

        $stmt = $this->pdo->prepare("
            INSERT INTO cron_runs (run_date, started_at, owner_scope)
            VALUES (:date, :started, :scope)
            ON DUPLICATE KEY UPDATE
                started_at = VALUES(started_at),
                finished_at = NULL,
                result_json = NULL
        ");

        $stmt->execute([
            'date' => $dateStr,
            'started' => $startedAt,
            'scope' => $scope
        ]);

        return $this->pdo->lastInsertId() ?: $this->getRunId($today, $scope);
    }

    /**
     * Finalizar ejecución con resultado
     */
    private function finishRun(int $runId, array $result): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE cron_runs
            SET finished_at = :finished, result_json = :result
            WHERE id = :id
        ");

        $stmt->execute([
            'id' => $runId,
            'finished' => Dates::toDateTimeString(Dates::todayGT()),
            'result' => json_encode($result)
        ]);
    }

    /**
     * Obtener ID de ejecución existente
     */
    private function getRunId(DateTimeImmutable $today, string $scope): int
    {
        $stmt = $this->pdo->prepare("
            SELECT id FROM cron_runs
            WHERE run_date = :date AND owner_scope = :scope
        ");
        $stmt->execute([
            'date' => Dates::toDateString($today),
            'scope' => $scope
        ]);

        return (int)$stmt->fetchColumn();
    }

    /**
     * Obtener todos los owner IDs
     */
    private function getAllOwners(): array
    {
        $stmt = $this->pdo->query("SELECT id FROM users ORDER BY id");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Enviar notificaciones push para el owner
     */
    private function sendPushNotifications(int $ownerId, DateTimeImmutable $today): int
    {
        $totalSent = 0;

        try {
            // Obtener datos del resumen diario para notificaciones
            $summaryData = $this->getDailySummaryData($ownerId, $today);

            // 1. Notificaciones de cobros pendientes hoy
            if (!empty($summaryData['cobros_hoy'])) {
                foreach ($summaryData['cobros_hoy'] as $cobro) {
                    $result = $this->pushService->sendPaymentReminder($ownerId, [
                        'cliente_id' => $cobro['cliente_id'],
                        'cliente_nombre' => $cobro['cliente_nombre'],
                        'monto_total' => $cobro['monto_total']
                    ]);

                    if ($result['success']) {
                        $totalSent += $result['sent_count'];
                    }
                }
            }

            // 2. Notificaciones de clientes atrasados
            if (!empty($summaryData['atrasados'])) {
                foreach ($summaryData['atrasados'] as $atrasado) {
                    $result = $this->pushService->sendOverdueAlert($ownerId, [
                        'cliente_id' => $atrasado['cliente_id'],
                        'cliente_nombre' => $atrasado['cliente_nombre'],
                        'monto_total' => $atrasado['monto_total'],
                        'dias_atraso' => $atrasado['dias_atraso']
                    ]);

                    if ($result['success']) {
                        $totalSent += $result['sent_count'];
                    }
                }
            }

            // 3. Resumen diario general (solo si hay datos relevantes)
            if (!empty($summaryData['cobros_hoy']) || !empty($summaryData['atrasados'])) {
                $result = $this->pushService->sendDailySummary($ownerId, [
                    'cobros_pendientes' => count($summaryData['cobros_hoy']),
                    'monto_pendiente' => array_sum(array_column($summaryData['cobros_hoy'], 'monto_total'))
                ]);

                if ($result['success']) {
                    $totalSent += $result['sent_count'];
                }
            }
        } catch (Exception $e) {
            error_log("Error enviando notificaciones push para owner {$ownerId}: " . $e->getMessage());
        }

        return $totalSent;
    }

    /**
     * Enviar email diario con resumen de cobros y cuentas por pagar
     */
    private function sendDailyEmailSummary(int $ownerId, DateTimeImmutable $today): bool
    {
        try {
            // Obtener datos completos del resumen para el owner
            $summaryData = $this->getDailySummaryData($ownerId, $today);

            // Agregar datos de cuentas por pagar que no están en getDailySummaryData
            $summaryData['cuentas_hoy'] = $this->getCuentasPorPagarHoy($ownerId, $today);

            // Enviar email usando el servicio
            $result = $this->emailService->sendDailySummaryEmail($ownerId, $summaryData);

            return $result;
        } catch (Exception $e) {
            error_log("Error enviando email diario para owner {$ownerId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtener cuentas por pagar del día para el owner
     */
    public function getCuentasPorPagarHoy(int $ownerId, DateTimeImmutable $today): array
    {
        try {
            $todayStr = Dates::toDateString($today);

            $stmt = $this->pdo->prepare("
                SELECT
                    c.id,
                    c.nombre_cuenta,
                    c.monto_cuenta,
                    c.fecha_vencimiento,
                    c.descripcion,
                    c.estado
                FROM cuentas_por_pagar c
                WHERE c.owner_id = :owner_id
                  AND DATE(c.fecha_vencimiento) = :today
                  AND c.estado IN ('pendiente', 'parcial')
                ORDER BY c.monto_cuenta DESC
            ");

            $stmt->execute([
                ':owner_id' => $ownerId,
                ':today' => $todayStr
            ]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error obteniendo cuentas por pagar para owner {$ownerId}: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Verificar si está en modo force (para CLI)
     */
    private function isForceMode(): bool
    {
        global $argc, $argv;
        return $argc > 0 && in_array('--force', $argv);
    }
}
