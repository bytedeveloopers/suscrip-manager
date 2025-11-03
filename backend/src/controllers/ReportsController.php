<?php

require_once __DIR__ . '/../services/ReportsService.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Csv.php';

class ReportsController
{
    private ReportsService $reportsService;
    private Csv $csvExporter;

    public function __construct()
    {
        $this->reportsService = new ReportsService();
        $this->csvExporter = new Csv();
    }

    /**
     * GET /api/reports/ingresos
     * Obtener reporte de ingresos con filtros y agrupación
     */
    public function getIngresos(): void
    {
        try {
            $session = require __DIR__ . '/../config/session.php';
            $ownerId = $session['user']['id'] ?? null;

            if (!$ownerId) {
                Response::error('Usuario no autenticado', 401);
                return;
            }

            // Validar parámetros requeridos
            $desde = $_GET['desde'] ?? null;
            $hasta = $_GET['hasta'] ?? null;

            if (!$desde || !$hasta) {
                Response::error('Los parámetros "desde" y "hasta" son requeridos', 400);
                return;
            }

            // Validar formato de fechas
            if (!$this->isValidDate($desde) || !$this->isValidDate($hasta)) {
                Response::error('Formato de fecha inválido. Use YYYY-MM-DD', 400);
                return;
            }

            // Validar rango de fechas
            if (strtotime($desde) > strtotime($hasta)) {
                Response::error('La fecha "desde" no puede ser mayor que "hasta"', 400);
                return;
            }

            // Obtener y validar parámetros opcionales
            $filters = [
                'owner_id' => $ownerId,
                'desde' => $desde,
                'hasta' => $hasta,
                'app_id' => $this->getValidatedIntParam('app_id'),
                'cliente_id' => $this->getValidatedIntParam('cliente_id'),
                'group_by' => $this->getValidatedGroupBy($_GET['group_by'] ?? 'none')
            ];

            // Parámetros de paginación (solo para group_by=none)
            $page = max(1, (int)($_GET['page'] ?? 1));
            $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));

            // Obtener datos
            $data = $this->reportsService->getIngresos($filters, $page, $limit);

            Response::json($data);
        } catch (InvalidArgumentException $e) {
            Response::error($e->getMessage(), 400);
        } catch (Exception $e) {
            error_log("Error en getIngresos: " . $e->getMessage());
            Response::error('Error interno del servidor', 500);
        }
    }

    /**
     * GET /api/reports/export.csv
     * Exportar reporte a CSV
     */
    public function exportCsv(): void
    {
        try {
            $session = require __DIR__ . '/../config/session.php';
            $ownerId = $session['user']['id'] ?? null;

            if (!$ownerId) {
                Response::error('Usuario no autenticado', 401);
                return;
            }

            // Validar parámetros requeridos
            $desde = $_GET['desde'] ?? null;
            $hasta = $_GET['hasta'] ?? null;

            if (!$desde || !$hasta) {
                Response::error('Los parámetros "desde" y "hasta" son requeridos', 400);
                return;
            }

            // Validar formato de fechas
            if (!$this->isValidDate($desde) || !$this->isValidDate($hasta)) {
                Response::error('Formato de fecha inválido. Use YYYY-MM-DD', 400);
                return;
            }

            // Obtener filtros
            $filters = [
                'owner_id' => $ownerId,
                'desde' => $desde,
                'hasta' => $hasta,
                'app_id' => $this->getValidatedIntParam('app_id'),
                'cliente_id' => $this->getValidatedIntParam('cliente_id'),
                'group_by' => $this->getValidatedGroupBy($_GET['group_by'] ?? 'none')
            ];

            // Para CSV, obtenemos todos los datos (sin paginación)
            if ($filters['group_by'] === 'none') {
                // Para detalles, obtener hasta 10000 registros máximo
                $data = $this->reportsService->getIngresos($filters, 1, 10000);
                $csvData = $data['data'];
            } else {
                // Para agrupaciones, obtener todos los datos
                $result = $this->reportsService->getIngresos($filters);
                $csvData = $result['data'];
            }

            // Generar y enviar CSV
            $this->csvExporter->export($csvData, $filters['group_by'], $filters);
        } catch (InvalidArgumentException $e) {
            Response::error($e->getMessage(), 400);
        } catch (Exception $e) {
            error_log("Error en exportCsv: " . $e->getMessage());
            Response::error('Error interno del servidor', 500);
        }
    }

    /**
     * Validar formato de fecha
     */
    private function isValidDate(string $date): bool
    {
        $dateTime = DateTime::createFromFormat('Y-m-d', $date);
        return $dateTime && $dateTime->format('Y-m-d') === $date;
    }

    /**
     * Obtener y validar parámetro entero
     */
    private function getValidatedIntParam(string $paramName): ?int
    {
        $value = $_GET[$paramName] ?? null;

        if ($value === null || $value === '') {
            return null;
        }

        if (!is_numeric($value) || (int)$value <= 0) {
            throw new InvalidArgumentException("El parámetro '{$paramName}' debe ser un entero positivo");
        }

        return (int)$value;
    }

    /**
     * Validar parámetro group_by
     */
    private function getValidatedGroupBy(string $groupBy): string
    {
        $validOptions = ['none', 'day', 'app', 'cliente'];

        if (!in_array($groupBy, $validOptions)) {
            throw new InvalidArgumentException(
                "El parámetro 'group_by' debe ser uno de: " . implode(', ', $validOptions)
            );
        }

        return $groupBy;
    }
}
