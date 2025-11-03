<?php

require_once __DIR__ . '/../services/DailyJob.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Dates.php';

class AdminController
{
    private DailyJob $dailyJob;

    public function __construct()
    {
        $this->dailyJob = new DailyJob();
    }

    /**
     * POST /api/admin/run-daily
     * Ejecutar job diario para el owner en sesión (solo pruebas)
     */
    public function runDaily(): void
    {
        try {
            // Verificar acceso (solo localhost o admin)
            if (!$this->hasAdminAccess()) {
                Response::error('Acceso denegado - Solo admin o localhost', 403);
                return;
            }

            // Obtener owner de la sesión
            $session = require __DIR__ . '/../config/session.php';
            $ownerId = $session['user']['id'] ?? null;

            if (!$ownerId) {
                Response::error('Usuario no autenticado', 401);
                return;
            }

            // Parsear request body
            $input = json_decode(file_get_contents('php://input'), true) ?? [];
            $force = $input['force'] ?? false;

            $startTime = microtime(true);
            $today = Dates::todayGT();

            // Verificar si ya se ejecutó para este owner hoy (scope 'single')
            if (!$force && $this->isAlreadyRun($ownerId, $today)) {
                $lastRun = $this->getLastRunTime($ownerId, $today);
                Response::json([
                    'ok' => true,
                    'date' => Dates::toDateString($today),
                    'owner_id' => $ownerId,
                    'already_ran' => true,
                    'message' => 'Job already ran today for this owner',
                    'last_run' => $lastRun,
                    'execution_time' => '0.0s'
                ]);
                return;
            }

            // Registrar ejecución manual
            $runId = $this->startManualRun($ownerId, $today);

            // Ejecutar job solo para este owner
            $result = $this->dailyJob->runOwner($ownerId, $today);

            // Preparar respuesta
            $response = [
                'ok' => true,
                'date' => Dates::toDateString($today),
                'owner_id' => $ownerId,
                'suscripciones_actualizadas' => $result['suscripciones_actualizadas'],
                'alerts_creadas' => $result['alerts_creadas'],
                'email_enviado' => $result['email_enviado'],
                'execution_time' => round(microtime(true) - $startTime, 2) . 's',
                'already_ran' => false
            ];

            // Finalizar registro de ejecución
            $this->finishManualRun($runId, $response);

            Response::json($response);
        } catch (Exception $e) {
            error_log("Error en runDaily: " . $e->getMessage());
            Response::error('Error interno del servidor: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Verificar si tiene acceso de administrador
     */
    private function hasAdminAccess(): bool
    {
        // Verificar si es localhost
        $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
        $isLocalhost = in_array($remoteAddr, ['127.0.0.1', '::1', 'localhost']);

        if ($isLocalhost) {
            return true;
        }

        // Verificar si el usuario tiene rol admin (opcional)
        $session = require __DIR__ . '/../config/session.php';
        $user = $session['user'] ?? null;

        // Si no hay sistema de roles, denegar acceso remoto por seguridad
        if (!$user) {
            return false;
        }

        // TODO: Implementar verificación de rol admin cuando se agregue el sistema de roles
        // return $user['is_admin'] ?? false;

        // Por ahora, solo permitir localhost para evitar exposición
        return false;
    }

    /**
     * Verificar si ya se ejecutó manualmente para este owner hoy
     */
    private function isAlreadyRun(int $ownerId, DateTimeImmutable $today): bool
    {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("
            SELECT id FROM cron_runs
            WHERE run_date = :date
              AND owner_scope = 'single'
              AND result_json LIKE :owner_pattern
        ");

        $stmt->execute([
            'date' => Dates::toDateString($today),
            'owner_pattern' => '%"owner_id":' . $ownerId . '%'
        ]);

        return $stmt->fetch() !== false;
    }

    /**
     * Obtener hora de última ejecución manual
     */
    private function getLastRunTime(int $ownerId, DateTimeImmutable $today): ?string
    {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("
            SELECT started_at FROM cron_runs
            WHERE run_date = :date
              AND owner_scope = 'single'
              AND result_json LIKE :owner_pattern
            ORDER BY started_at DESC LIMIT 1
        ");

        $stmt->execute([
            'date' => Dates::toDateString($today),
            'owner_pattern' => '%"owner_id":' . $ownerId . '%'
        ]);

        return $stmt->fetchColumn() ?: null;
    }

    /**
     * Registrar inicio de ejecución manual
     */
    private function startManualRun(int $ownerId, DateTimeImmutable $today): int
    {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("
            INSERT INTO cron_runs (run_date, started_at, owner_scope)
            VALUES (:date, :started, 'single')
        ");

        $stmt->execute([
            'date' => Dates::toDateString($today),
            'started' => Dates::toDateTimeString(Dates::todayGT())
        ]);

        return $pdo->lastInsertId();
    }

    /**
     * Finalizar ejecución manual con resultado
     */
    private function finishManualRun(int $runId, array $result): void
    {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("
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
}
