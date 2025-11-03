#!/usr/bin/env php
<?php
/**
 * Job Diario - Sistema de Suscripciones
 *
 * Ejecuta clasificación de suscripciones, actualización de estados,
 * generación de alertas y envío de reportes diarios.
 *
 * Uso:
 *   php daily.php                - Ejecución normal
 *   php daily.php --force        - Forzar re-ejecución
 *   php daily.php --debug        - Modo debug con salida verbose
 *
 * Configuración Cron:
 *   0 9 * * * /usr/bin/php /path/to/daily.php >> /path/to/cron.log 2>&1
 */

// Establecer timezone de Guatemala para toda la ejecución
date_default_timezone_set('America/Guatemala');

// Cargar autoloader de Composer primero
require_once __DIR__ . '/../vendor/autoload.php';

// Paths relativos desde el directorio cron/
require_once __DIR__ . '/../src/config/env.php';
require_once __DIR__ . '/../src/services/DailyJob.php';
require_once __DIR__ . '/../src/utils/Dates.php';

// Función para logging con timestamp
function logMessage($message, $isDebug = false)
{
    global $debugMode;
    if ($isDebug && !$debugMode) return;

    $timestamp = date('Y-m-d H:i:s');
    fwrite(STDERR, "[{$timestamp}] {$message}\n");
}

// Función para salida JSON final
function outputResult($result)
{
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
}

// Parsear argumentos
$debugMode = in_array('--debug', $argv);
$forceMode = in_array('--force', $argv);
$helpMode = in_array('--help', $argv) || in_array('-h', $argv);

// Mostrar ayuda si se solicita
if ($helpMode) {
    echo "Job Diario - Sistema de Suscripciones\n\n";
    echo "Uso: php daily.php [opciones]\n\n";
    echo "Opciones:\n";
    echo "  --force    Forzar re-ejecución aunque ya se haya ejecutado hoy\n";
    echo "  --debug    Mostrar salida detallada del proceso\n";
    echo "  --help     Mostrar esta ayuda\n\n";
    echo "Ejemplos:\n";
    echo "  php daily.php\n";
    echo "  php daily.php --force --debug\n\n";
    exit(0);
}

// Iniciar ejecución
$startTime = microtime(true);
$today = Dates::todayGT();

logMessage("Iniciando job diario para " . Dates::toDateString($today));

if ($forceMode) {
    logMessage("Modo FORCE activado - se re-ejecutará aunque ya haya corrido hoy", true);
}

if ($debugMode) {
    logMessage("Modo DEBUG activado", true);
}

try {
    // Crear instancia del servicio
    $dailyJob = new DailyJob();

    logMessage("Servicio DailyJob inicializado", true);

    // Ejecutar job para todos los owners
    logMessage("Ejecutando job para todos los owners...", true);
    $result = $dailyJob->runAllOwners($today);

    // Logging condicional según resultado
    if ($result['success']) {
        if ($result['already_ran']) {
            logMessage("Job ya ejecutado hoy - " . $result['message']);
        } else {
            logMessage("Job completado exitosamente");
            logMessage("Owners procesados: " . $result['owners'], true);
            logMessage("Suscripciones actualizadas: " . $result['suscripciones_actualizadas'], true);
            logMessage("Alertas generadas: " . $result['alerts'], true);
            logMessage("Emails enviados: " . $result['emails_enviados'], true);
        }
    } else {
        logMessage("ERROR: " . $result['error']);
    }

    logMessage("Tiempo total: " . ($result['execution_time'] ?? '0s'), true);

    // Salida JSON para automatización
    outputResult($result);

    // Exit code según resultado
    exit($result['success'] ? 0 : 1);
} catch (Exception $e) {
    $executionTime = round(microtime(true) - $startTime, 2) . 's';

    $errorResult = [
        'date' => Dates::toDateString($today),
        'success' => false,
        'error' => $e->getMessage(),
        'execution_time' => $executionTime,
        'trace' => $debugMode ? $e->getTraceAsString() : null
    ];

    logMessage("ERROR CRÍTICO: " . $e->getMessage());

    if ($debugMode) {
        logMessage("Stack trace:\n" . $e->getTraceAsString(), true);
    }

    outputResult($errorResult);
    exit(1);
}
