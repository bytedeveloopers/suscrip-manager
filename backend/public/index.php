<?php
// Servidor básico sin dependencias
header('Content-Type: application/json');

// CORS dinámico para localhost en diferentes puertos
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowedOrigins = ['http://localhost:3000', 'http://localhost:3001'];
if (in_array($origin, $allowedOrigins)) {
    header('Access-Control-Allow-Origin: ' . $origin);
} else {
    header('Access-Control-Allow-Origin: http://localhost:3000');
}

header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// Helper function para autenticación
function authenticateUser()
{
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    $testParam = $_GET['test'] ?? '';

    // Permitir modo test
    if (empty($authHeader) || !str_starts_with($authHeader, 'Bearer ')) {
        if ($testParam === 'true') {
            return 1; // Usuario demo para test
        }
        http_response_code(401);
        echo json_encode(['error' => 'Token no proporcionado']);
        exit;
    }

    $token = substr($authHeader, 7);

    // Validar y decodificar token
    if (str_starts_with($token, 'token-')) {
        $tokenData = substr($token, 6);
        $decoded = base64_decode($tokenData);

        if ($decoded && strpos($decoded, ':') !== false) {
            [$userId, $email] = explode(':', $decoded, 2);
            return (int)$userId;
        }
    }

    http_response_code(401);
    echo json_encode(['error' => 'Token inválido']);
    exit;
}

// Helper function para mapear nombres de apps de BD a IDs frontend
function mapAppNameToId($appName)
{
    $reverseMapping = [
        'Netflix' => 'netflix',
        'Spotify' => 'spotify',
        'Disney+' => 'disney',
        'Amazon Prime' => 'amazon-prime',
        'HBO Max' => 'hbo-max',
        'YouTube Premium' => 'youtube-premium',
        'Apple Music' => 'apple-music',
        'Crunchyroll' => 'crunchyroll',
        'Paramount+' => 'paramount',
        'Otro' => 'otro'
    ];

    return $reverseMapping[$appName] ?? strtolower(str_replace(' ', '-', $appName));
}

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// Remover el prefijo del directorio si existe
$uri = str_replace('/suscrip-manager/backend/public', '', $uri);

// Health check
if ($uri === '/' || $uri === '') {
    echo json_encode(['status' => 'OK', 'message' => 'API funcionando']);
    exit;
}

// Login básico
if ($method === 'POST' && $uri === '/api/auth/login') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input || !isset($input['email']) || !isset($input['password'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Email y contraseña requeridos']);
        exit;
    }

    // Conexión directa a BD sin dependencias
    try {
        $pdo = new PDO(
            'mysql:host=localhost;dbname=gestor_suscripciones;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        $stmt = $pdo->prepare('SELECT id, email, name, password_hash FROM users WHERE email = ?');
        $stmt->execute([$input['email']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($input['password'], $user['password_hash'])) {
            // Crear un token que incluya el ID del usuario (muy básico, en prod usaríamos JWT)
            $token = 'token-' . base64_encode($user['id'] . ':' . $user['email']);

            echo json_encode([
                'user' => [
                    'id' => $user['id'],
                    'email' => $user['email'],
                    'name' => $user['name']
                ],
                'token' => $token
            ]);
        } else {
            http_response_code(401);
            echo json_encode(['error' => 'Credenciales inválidas']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error de servidor: ' . $e->getMessage()]);
    }
    exit;
}

// GET /api/auth/me - Verificar usuario autenticado
if ($method === 'GET' && $uri === '/api/auth/me') {
    // Verificar si hay token en headers
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';

    if (empty($authHeader) || !str_starts_with($authHeader, 'Bearer ')) {
        http_response_code(401);
        echo json_encode(['error' => 'Token no proporcionado']);
        exit;
    }

    $token = substr($authHeader, 7); // Remover "Bearer "

    // Validar y decodificar token
    if (str_starts_with($token, 'token-')) {
        $tokenData = substr($token, 6); // Remover "token-"
        $decoded = base64_decode($tokenData);

        if ($decoded && strpos($decoded, ':') !== false) {
            [$userId, $email] = explode(':', $decoded, 2);

            // Buscar usuario en BD para devolver info actualizada
            try {
                $pdo = new PDO(
                    'mysql:host=localhost;dbname=gestor_suscripciones;charset=utf8mb4',
                    'root',
                    '',
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );

                $stmt = $pdo->prepare('SELECT id, email, name FROM users WHERE id = ? AND email = ?');
                $stmt->execute([$userId, $email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user) {
                    echo json_encode(['user' => $user]);
                } else {
                    http_response_code(401);
                    echo json_encode(['error' => 'Usuario no encontrado']);
                }
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['error' => 'Error de servidor: ' . $e->getMessage()]);
            }
        } else {
            http_response_code(401);
            echo json_encode(['error' => 'Token malformado']);
        }
    } else {
        http_response_code(401);
        echo json_encode(['error' => 'Token inválido']);
    }
    exit;
}

// GET /api/summary - Dashboard principal
if ($method === 'GET' && $uri === '/api/summary') {
    $userId = authenticateUser();
    try {
        $pdo = new PDO(
            'mysql:host=localhost;dbname=gestor_suscripciones;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        // KPIs principales con datos reales
        $kpisStmt = $pdo->prepare('
            SELECT
                -- Clientes
                COUNT(DISTINCT c.id) as total_clientes,
                COUNT(DISTINCT CASE WHEN c.is_active = 1 THEN c.id END) as clientes_activos,
                COUNT(DISTINCT CASE WHEN c.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN c.id END) as clientes_nuevos_mes,

                -- Suscripciones
                COUNT(DISTINCT cs.id) as total_suscripciones,
                COUNT(DISTINCT CASE WHEN cs.is_active = 1 THEN cs.id END) as suscripciones_activas,

                -- Ingresos
                COALESCE(SUM(CASE WHEN cs.is_active = 1 THEN cs.monthly_price END), 0) as ingresos_mensuales_estimados,

                -- Morosidad
                COUNT(DISTINCT CASE WHEN cs.is_active = 1 AND cs.next_payment_date < CURDATE() THEN cs.cliente_id END) as clientes_morosos,
                COUNT(DISTINCT CASE WHEN cs.is_active = 1 AND cs.next_payment_date = CURDATE() THEN cs.cliente_id END) as clientes_vencen_hoy,
                COUNT(DISTINCT CASE WHEN cs.is_active = 1 AND cs.next_payment_date BETWEEN DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN cs.cliente_id END) as clientes_vencen_semana,

                -- Totales de dinero
                COALESCE(SUM(CASE WHEN cs.is_active = 1 AND cs.next_payment_date < CURDATE() THEN cs.monthly_price END), 0) as dinero_atrasado,
                COALESCE(SUM(CASE WHEN cs.is_active = 1 AND cs.next_payment_date = CURDATE() THEN cs.monthly_price END), 0) as dinero_hoy,
                COALESCE(SUM(CASE WHEN cs.is_active = 1 AND cs.next_payment_date BETWEEN DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN cs.monthly_price END), 0) as dinero_proxima_semana

            FROM clientes c
            LEFT JOIN cliente_suscripciones cs ON c.id = cs.cliente_id
            WHERE c.owner_id = ? AND (cs.owner_id = ? OR cs.owner_id IS NULL)
        ');
        $kpisStmt->execute([$userId, $userId]);
        $kpis = $kpisStmt->fetch(PDO::FETCH_ASSOC);

        // Clientes que deben cobrar HOY
        $hoyStmt = $pdo->prepare('
            SELECT DISTINCT
                c.id as cliente_id,
                c.name as cliente_nombre,
                c.phone as telefono,
                cs.next_payment_date,
                SUM(cs.monthly_price) as monto_total,
                GROUP_CONCAT(a.name SEPARATOR ", ") as apps
            FROM clientes c
            JOIN cliente_suscripciones cs ON c.id = cs.cliente_id
            JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
            JOIN apps a ON ac.app_id = a.id
            WHERE c.owner_id = ? AND cs.is_active = 1 AND cs.next_payment_date = CURDATE()
            GROUP BY c.id, c.name, c.phone, cs.next_payment_date
            ORDER BY monto_total DESC
        ');
        $hoyStmt->execute([$userId]);
        $cobrarHoy = $hoyStmt->fetchAll(PDO::FETCH_ASSOC);

        // Clientes ATRASADOS
        $atrasadosStmt = $pdo->prepare('
            SELECT DISTINCT
                c.id as cliente_id,
                c.name as cliente_nombre,
                c.phone as telefono,
                cs.next_payment_date,
                DATEDIFF(CURDATE(), cs.next_payment_date) as dias_atraso,
                SUM(cs.monthly_price) as monto_total,
                GROUP_CONCAT(a.name SEPARATOR ", ") as apps
            FROM clientes c
            JOIN cliente_suscripciones cs ON c.id = cs.cliente_id
            JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
            JOIN apps a ON ac.app_id = a.id
            WHERE c.owner_id = ? AND cs.is_active = 1 AND cs.next_payment_date < CURDATE()
            GROUP BY c.id, c.name, c.phone, cs.next_payment_date
            ORDER BY dias_atraso DESC, monto_total DESC
            LIMIT 10
        ');
        $atrasadosStmt->execute([$userId]);
        $atrasados = $atrasadosStmt->fetchAll(PDO::FETCH_ASSOC);

        // Próximos 7 días
        $proximosStmt = $pdo->prepare('
            SELECT DISTINCT
                c.id as cliente_id,
                c.name as cliente_nombre,
                c.phone as telefono,
                cs.next_payment_date,
                DATEDIFF(cs.next_payment_date, CURDATE()) as dias_restantes,
                SUM(cs.monthly_price) as monto_total,
                GROUP_CONCAT(a.name SEPARATOR ", ") as apps
            FROM clientes c
            JOIN cliente_suscripciones cs ON c.id = cs.cliente_id
            JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
            JOIN apps a ON ac.app_id = a.id
            WHERE c.owner_id = ? AND cs.is_active = 1
                AND cs.next_payment_date BETWEEN DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
            GROUP BY c.id, c.name, c.phone, cs.next_payment_date
            ORDER BY cs.next_payment_date ASC, monto_total DESC
        ');
        $proximosStmt->execute([$userId]);
        $proximos = $proximosStmt->fetchAll(PDO::FETCH_ASSOC);

        // Estadísticas de ingresos del mes actual
        $ingresosStmt = $pdo->prepare('
            SELECT
                COALESCE(SUM(amount), 0) as ingresos_mes_actual,
                COUNT(*) as pagos_mes_actual
            FROM pagos
            WHERE owner_id = ?
                AND MONTH(payment_date) = MONTH(CURDATE())
                AND YEAR(payment_date) = YEAR(CURDATE())
        ');
        $ingresosStmt->execute([$userId]);
        $ingresosMes = $ingresosStmt->fetch(PDO::FETCH_ASSOC);

        $summaryData = [
            'tz' => 'America/Guatemala',
            'hoy' => date('Y-m-d'),
            'cobrar_hoy' => $cobrarHoy,
            'proximos_7_dias' => $proximos,
            'atrasados' => $atrasados,
            'kpis' => [
                'total_clientes' => (int)$kpis['total_clientes'],
                'clientes_activos' => (int)$kpis['clientes_activos'],
                'clientes_nuevos_mes' => (int)$kpis['clientes_nuevos_mes'],
                'total_suscripciones' => (int)$kpis['total_suscripciones'],
                'suscripciones_activas' => (int)$kpis['suscripciones_activas'],
                'ingresos_mensuales_estimados' => (float)$kpis['ingresos_mensuales_estimados'],
                'ingresos_mes_actual' => (float)$ingresosMes['ingresos_mes_actual'],
                'pagos_mes_actual' => (int)$ingresosMes['pagos_mes_actual'],
                'clientes_morosos' => (int)$kpis['clientes_morosos'],
                'clientes_vencen_hoy' => (int)$kpis['clientes_vencen_hoy'],
                'clientes_vencen_semana' => (int)$kpis['clientes_vencen_semana'],
                'dinero_atrasado' => (float)$kpis['dinero_atrasado'],
                'dinero_hoy' => (float)$kpis['dinero_hoy'],
                'dinero_proxima_semana' => (float)$kpis['dinero_proxima_semana'],
                'total_cobrar_hoy' => (float)$kpis['dinero_hoy'],
                'total_prox_7' => (float)$kpis['dinero_proxima_semana'],
                'total_atrasados' => (float)$kpis['dinero_atrasado'],
                'cuentas_pagar_hoy' => 0,
                'cuentas_pagar_prox_7' => 0,
                'cuentas_pagar_atrasadas' => 0
            ]
        ];

        echo json_encode($summaryData);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error de servidor: ' . $e->getMessage()]);
    }
    exit;
}

// GET/POST /api/clients - Gestión de clientes
if (preg_match('#^/api/clients(/\d+)?$#', $uri, $matches)) {
    $userId = authenticateUser();
    try {
        $pdo = new PDO(
            'mysql:host=localhost;dbname=gestor_suscripciones;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        if ($method === 'GET') {
            if (isset($matches[1])) {
                // GET /api/clients/{id} - Obtener cliente específico
                $clienteId = (int)substr($matches[1], 1);
                $stmt = $pdo->prepare('
                    SELECT c.id, c.name as nombre, c.phone as telefono, c.pin, c.fecha_pago,
                           c.is_active as activo, c.created_at, c.updated_at
                    FROM clientes c
                    WHERE c.id = ? AND c.owner_id = ?
                ');
                $stmt->execute([$clienteId, $userId]);
                $cliente = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$cliente) {
                    http_response_code(404);
                    echo json_encode(['error' => 'Cliente no encontrado']);
                    exit;
                }

                // Mapear a estructura esperada
                $cliente['estado'] = $cliente['activo'] ? 'activo' : 'inactivo';
                unset($cliente['activo']);

                // Obtener suscripciones del cliente
                $susStmt = $pdo->prepare('
                    SELECT cs.id, cs.app_cuenta_id, cs.monthly_price, cs.start_date, cs.next_payment_date,
                           cs.is_active, a.correo as cuenta_correo, a.app_id as app_nombre
                    FROM cliente_suscripciones cs
                    JOIN app_cuentas a ON cs.app_cuenta_id = a.id
                    WHERE cs.cliente_id = ? AND cs.owner_id = ?
                ');
                $susStmt->execute([$clienteId, $userId]);
                $cliente['suscripciones'] = $susStmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode($cliente);
            } else {
                // GET /api/clients - Listar clientes con paginación
                $pagina = (int)($_GET['pagina'] ?? 1);
                $porPagina = (int)($_GET['por_pagina'] ?? 10);
                $buscar = $_GET['buscar'] ?? '';
                $estado = $_GET['estado'] ?? '';
                $app_filtro = $_GET['app'] ?? '';

                $offset = ($pagina - 1) * $porPagina;

                // Construir WHERE clause
                $whereConditions = ['c.owner_id = ?'];
                $params = [$userId];
                $needsJoinApps = false;

                if (!empty($buscar)) {
                    // Buscar por nombre, teléfono o correo de suscripciones
                    $whereConditions[] = '(c.name LIKE ? OR c.phone LIKE ? OR EXISTS (
                        SELECT 1 FROM cliente_suscripciones cs2
                        JOIN app_cuentas ac2 ON cs2.app_cuenta_id = ac2.id
                        WHERE cs2.cliente_id = c.id AND ac2.correo LIKE ?
                    ))';
                    $params[] = "%$buscar%";
                    $params[] = "%$buscar%";
                    $params[] = "%$buscar%";
                }

                if (!empty($estado)) {
                    $whereConditions[] = 'c.is_active = ?';
                    $params[] = ($estado === 'activo') ? 1 : 0;
                }

                if (!empty($app_filtro)) {
                    $whereConditions[] = 'EXISTS (
                        SELECT 1 FROM cliente_suscripciones cs3
                        JOIN app_cuentas ac3 ON cs3.app_cuenta_id = ac3.id
                        JOIN apps a3 ON ac3.app_id = a3.id
                        WHERE cs3.cliente_id = c.id AND cs3.is_active = 1 AND a3.name = ?
                    )';
                    $params[] = $app_filtro;
                }

                $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);

                // Contar total
                $countStmt = $pdo->prepare("
                    SELECT COUNT(*) FROM clientes c $whereClause
                ");
                $countStmt->execute($params);
                $total = $countStmt->fetchColumn();

                // Obtener clientes con conteo de suscripciones activas y fecha mínima de próximo pago
                $stmt = $pdo->prepare("
                    SELECT c.id, c.name as nombre, c.phone as telefono, c.pin, c.fecha_pago,
                           c.is_active as activo, c.created_at, c.updated_at,
                           COUNT(cs.id) as suscripciones_activas,
                           MIN(cs.next_payment_date) as proximo_pago_minimo,
                           CASE
                               WHEN MIN(cs.next_payment_date) IS NULL THEN 2
                               WHEN MIN(cs.next_payment_date) <= CURDATE() THEN 0
                               ELSE 1
                           END as estado_deuda
                    FROM clientes c
                    LEFT JOIN cliente_suscripciones cs ON c.id = cs.cliente_id AND cs.is_active = 1
                    $whereClause
                    GROUP BY c.id
                    ORDER BY estado_deuda ASC, proximo_pago_minimo ASC, c.created_at DESC
                    LIMIT $porPagina OFFSET $offset
                ");
                $stmt->execute($params);
                $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Mapear estados y obtener suscripciones
                foreach ($clientes as &$cliente) {
                    $cliente['estado'] = $cliente['activo'] ? 'activo' : 'inactivo';
                    unset($cliente['activo']);

                    // Obtener suscripciones del cliente con nombres de apps
                    $susStmt = $pdo->prepare("
                        SELECT cs.id, cs.monthly_price, cs.start_date, cs.next_payment_date, cs.is_active,
                               ac.correo as cuenta_correo, a.name as app_nombre
                        FROM cliente_suscripciones cs
                        JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
                        JOIN apps a ON ac.app_id = a.id
                        WHERE cs.cliente_id = ? AND cs.is_active = 1
                        ORDER BY a.name
                    ");
                    $susStmt->execute([$cliente['id']]);
                    $cliente['suscripciones'] = $susStmt->fetchAll(PDO::FETCH_ASSOC);
                }

                $totalPaginas = ceil($total / $porPagina);

                echo json_encode([
                    'data' => $clientes,
                    'page' => $pagina,
                    'limit' => $porPagina,
                    'total' => $total,
                    'pages' => $totalPaginas
                ]);
            }
        } else if ($method === 'POST') {
            // POST /api/clients - Crear nuevo cliente
            $input = json_decode(file_get_contents('php://input'), true);

            // Debug: Log de datos recibidos
            error_log("POST /api/clients - Datos recibidos: " . json_encode($input));
            error_log("POST /api/clients - UserId: " . $userId);

            if (!$input || empty($input['nombre'])) {
                error_log("POST /api/clients - Error: Nombre requerido");
                http_response_code(400);
                echo json_encode(['error' => 'El nombre es requerido']);
                exit;
            }

            if (!isset($input['suscripciones']) || empty($input['suscripciones'])) {
                error_log("POST /api/clients - Error: No hay suscripciones");
                http_response_code(400);
                echo json_encode(['error' => 'Se requiere al menos una suscripción']);
                exit;
            }

            error_log("POST /api/clients - Validando " . count($input['suscripciones']) . " suscripciones");

            // Verificar que todas las cuentas existen, pertenecen al usuario y tienen capacidad
            foreach ($input['suscripciones'] as $suscripcion) {
                // Verificar cuenta existe y pertenece al usuario
                $cuentaStmt = $pdo->prepare('SELECT id, capacidad, correo FROM app_cuentas WHERE id = ? AND owner_id = ?');
                $cuentaStmt->execute([$suscripcion['app_cuenta_id'], $userId]);
                $cuenta = $cuentaStmt->fetch(PDO::FETCH_ASSOC);

                if (!$cuenta) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Una o más cuentas no son válidas']);
                    exit;
                }

                // Verificar capacidad de la cuenta
                $usadosStmt = $pdo->prepare('
                    SELECT COUNT(*) as usados
                    FROM cliente_suscripciones
                    WHERE app_cuenta_id = ? AND is_active = 1
                ');
                $usadosStmt->execute([$suscripcion['app_cuenta_id']]);
                $usados = $usadosStmt->fetchColumn();

                if ($usados >= $cuenta['capacidad']) {
                    error_log("POST /api/clients - Capacidad excedida para cuenta {$cuenta['correo']}: {$usados}/{$cuenta['capacidad']}");
                    http_response_code(400);
                    echo json_encode([
                        'error' => "La cuenta {$cuenta['correo']} ya alcanzó su capacidad máxima ({$cuenta['capacidad']} usuarios)"
                    ]);
                    exit;
                }

                error_log("POST /api/clients - Cuenta {$cuenta['correo']}: {$usados}/{$cuenta['capacidad']} usuarios");
            }

            // Iniciar transacción
            $pdo->beginTransaction();

            try {
                // Si no se proporciona fecha_pago, usar fecha actual
                $fechaPago = $input['fecha_pago'] ?? date('Y-m-d');

                // Crear cliente
                $stmt = $pdo->prepare('
                    INSERT INTO clientes (owner_id, name, phone, pin, fecha_pago, is_active)
                    VALUES (?, ?, ?, ?, ?, ?)
                ');
                $stmt->execute([
                    $userId,
                    $input['nombre'],
                    $input['telefono'] ?? null,
                    $input['pin'] ?? null,
                    $fechaPago,
                    ($input['estado'] ?? 'activo') === 'activo' ? 1 : 0
                ]);

                $clienteId = $pdo->lastInsertId();

                // Crear suscripciones
                error_log("POST /api/clients - Creando cliente ID: " . $clienteId);
                foreach ($input['suscripciones'] as $index => $suscripcion) {
                    error_log("POST /api/clients - Procesando suscripción " . ($index + 1) . ": " . json_encode($suscripcion));

                    // Obtener precio de la cuenta
                    $cuentaStmt = $pdo->prepare('SELECT precio_venta FROM app_cuentas WHERE id = ? AND owner_id = ?');
                    $cuentaStmt->execute([$suscripcion['app_cuenta_id'], $userId]);
                    $cuenta = $cuentaStmt->fetch(PDO::FETCH_ASSOC);

                    if (!$cuenta) {
                        error_log("POST /api/clients - Error: Cuenta no encontrada: " . $suscripcion['app_cuenta_id']);
                        throw new Exception("Cuenta no encontrada: " . $suscripcion['app_cuenta_id']);
                    }

                    $precio = floatval($cuenta['precio_venta'] ?? 0);
                    error_log("POST /api/clients - Precio obtenido: " . $precio);
                    $susStmt = $pdo->prepare('
                        INSERT INTO cliente_suscripciones
                        (owner_id, cliente_id, app_cuenta_id, monthly_price, start_date, next_payment_date, is_active)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ');
                    $susStmt->execute([
                        $userId,
                        $clienteId,
                        $suscripcion['app_cuenta_id'],
                        $precio,
                        $suscripcion['fecha_inicio'] ?? date('Y-m-d'),
                        $fechaPago,
                        1
                    ]);

                    error_log("POST /api/clients - Suscripción creada para cuenta: " . $suscripcion['app_cuenta_id']);
                }

                error_log("POST /api/clients - Commit exitoso para cliente: " . $clienteId);
                $pdo->commit();

                // Devolver cliente creado con suscripciones
                $stmt = $pdo->prepare('
                    SELECT c.id, c.name as nombre, c.phone as telefono, c.pin, c.fecha_pago,
                           c.is_active as activo, c.created_at, c.updated_at
                    FROM clientes c
                    WHERE c.id = ?
                ');
                $stmt->execute([$clienteId]);
                $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
                $cliente['estado'] = $cliente['activo'] ? 'activo' : 'inactivo';
                unset($cliente['activo']);

                // Obtener suscripciones del cliente
                $susStmt = $pdo->prepare('
                    SELECT cs.id, cs.app_cuenta_id, cs.monthly_price, cs.start_date, cs.next_payment_date,
                           cs.is_active, a.correo as cuenta_correo, a.app_id as app_nombre
                    FROM cliente_suscripciones cs
                    JOIN app_cuentas a ON cs.app_cuenta_id = a.id
                    WHERE cs.cliente_id = ?
                ');
                $susStmt->execute([$clienteId]);
                $cliente['suscripciones'] = $susStmt->fetchAll(PDO::FETCH_ASSOC);

                http_response_code(201);
                echo json_encode($cliente);
            } catch (Exception $e) {
                error_log("POST /api/clients - Error en transacción: " . $e->getMessage());
                error_log("POST /api/clients - Stack trace: " . $e->getTraceAsString());
                $pdo->rollBack();
                http_response_code(500);
                echo json_encode(['error' => 'Error al crear cliente: ' . $e->getMessage()]);
            }
        } else if ($method === 'PATCH') {
            // PATCH /api/clients/{id} - Actualizar cliente existente
            if (!isset($matches[1])) {
                http_response_code(400);
                echo json_encode(['error' => 'ID de cliente requerido']);
                exit;
            }

            $clienteId = (int)substr($matches[1], 1);
            $input = json_decode(file_get_contents('php://input'), true);

            if (!$input) {
                http_response_code(400);
                echo json_encode(['error' => 'Datos de entrada inválidos']);
                exit;
            }

            // Verificar que el cliente existe y pertenece al usuario
            $stmt = $pdo->prepare('SELECT id FROM clientes WHERE id = ? AND owner_id = ?');
            $stmt->execute([$clienteId, $userId]);
            if (!$stmt->fetch()) {
                http_response_code(404);
                echo json_encode(['error' => 'Cliente no encontrado']);
                exit;
            }

            // Construir UPDATE dinámico
            $updateFields = [];
            $params = [];

            if (isset($input['nombre']) && !empty($input['nombre'])) {
                $updateFields[] = 'name = ?';
                $params[] = $input['nombre'];
            }



            if (isset($input['telefono'])) {
                $updateFields[] = 'phone = ?';
                $params[] = $input['telefono'];
            }

            if (isset($input['pin'])) {
                $updateFields[] = 'pin = ?';
                $params[] = $input['pin'];
            }

            if (isset($input['fecha_pago'])) {
                $updateFields[] = 'fecha_pago = ?';
                $params[] = $input['fecha_pago'];
            }

            if (isset($input['estado'])) {
                $updateFields[] = 'is_active = ?';
                $params[] = $input['estado'] === 'activo' ? 1 : 0;
            }

            if (empty($updateFields)) {
                http_response_code(400);
                echo json_encode(['error' => 'No hay datos para actualizar']);
                exit;
            }

            $params[] = $clienteId;
            $updateFields[] = 'updated_at = NOW()';

            $stmt = $pdo->prepare('
                UPDATE clientes
                SET ' . implode(', ', $updateFields) . '
                WHERE id = ?
            ');
            $stmt->execute($params);

            // Devolver cliente actualizado con suscripciones
            $stmt = $pdo->prepare('
                SELECT c.id, c.name as nombre, c.phone as telefono, c.pin, c.fecha_pago,
                       c.is_active as activo, c.created_at, c.updated_at
                FROM clientes c
                WHERE c.id = ?
            ');
            $stmt->execute([$clienteId]);
            $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
            $cliente['estado'] = $cliente['activo'] ? 'activo' : 'inactivo';
            unset($cliente['activo']);

            // Obtener suscripciones del cliente
            $susStmt = $pdo->prepare('
                SELECT cs.id, cs.app_cuenta_id, cs.monthly_price, cs.start_date, cs.next_payment_date,
                       cs.is_active, a.correo as cuenta_correo, a.app_id as app_nombre
                FROM cliente_suscripciones cs
                JOIN app_cuentas a ON cs.app_cuenta_id = a.id
                WHERE cs.cliente_id = ? AND cs.owner_id = ?
            ');
            $susStmt->execute([$clienteId, $userId]);
            $cliente['suscripciones'] = $susStmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode($cliente);
        } else if ($method === 'DELETE' && isset($matches[1])) {
            // DELETE /api/clients/{id} - Eliminar cliente
            $clienteId = (int)substr($matches[1], 1);

            // Verificar que el cliente existe y pertenece al usuario
            $stmt = $pdo->prepare('SELECT id FROM clientes WHERE id = ? AND owner_id = ?');
            $stmt->execute([$clienteId, $userId]);
            if (!$stmt->fetch()) {
                http_response_code(404);
                echo json_encode(['error' => 'Cliente no encontrado']);
                exit;
            }

            try {
                $pdo->beginTransaction();

                // Eliminar suscripciones del cliente primero
                $stmt = $pdo->prepare('DELETE FROM cliente_suscripciones WHERE cliente_id = ?');
                $stmt->execute([$clienteId]);

                // Eliminar el cliente
                $stmt = $pdo->prepare('DELETE FROM clientes WHERE id = ? AND owner_id = ?');
                $stmt->execute([$clienteId, $userId]);

                $pdo->commit();

                echo json_encode(['message' => 'Cliente eliminado exitosamente']);
            } catch (Exception $e) {
                $pdo->rollBack();
                http_response_code(500);
                echo json_encode(['error' => 'Error al eliminar cliente: ' . $e->getMessage()]);
            }
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error de servidor: ' . $e->getMessage()]);
    }
    exit;
}

// GET/POST /api/payments - Gestión de pagos
if (preg_match('#^/api/payments(/\d+)?$#', $uri, $matches)) {
    $userId = authenticateUser();
    try {
        $pdo = new PDO(
            'mysql:host=localhost;dbname=gestor_suscripciones;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        if ($method === 'GET') {
            if (isset($matches[1])) {
                // GET /api/payments/{id} - Obtener pago específico
                $pagoId = (int)substr($matches[1], 1);
                $stmt = $pdo->prepare('
                    SELECT p.id, p.cliente_id, c.name as cliente_nombre,
                           p.amount as monto_total, p.months_paid as meses_pagados,
                           p.num_boleta, p.num_autorizacion, p.notes as nota,
                           p.payment_date as pagado_at, p.created_at, p.updated_at
                    FROM pagos p
                    JOIN clientes c ON p.cliente_id = c.id
                    WHERE p.id = ? AND p.owner_id = ?
                ');
                $stmt->execute([$pagoId, $userId]);
                $pago = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$pago) {
                    http_response_code(404);
                    echo json_encode(['error' => 'Pago no encontrado']);
                    exit;
                }

                // Agregar detalle vacío por ahora (se puede implementar después con tabla de detalles)
                $pago['detalle'] = [];

                echo json_encode($pago);
            } else {
                // GET /api/payments - Listar pagos con filtros
                $clienteId = $_GET['cliente_id'] ?? '';
                $desde = $_GET['desde'] ?? '';
                $hasta = $_GET['hasta'] ?? '';
                $page = (int)($_GET['page'] ?? 1);
                $limit = (int)($_GET['limit'] ?? 10);

                $offset = ($page - 1) * $limit;

                // Construir WHERE clause
                $whereConditions = ['p.owner_id = ?'];
                $params = [$userId];

                if (!empty($clienteId)) {
                    $whereConditions[] = 'p.cliente_id = ?';
                    $params[] = $clienteId;
                }

                if (!empty($desde)) {
                    $whereConditions[] = 'p.payment_date >= ?';
                    $params[] = $desde;
                }

                if (!empty($hasta)) {
                    $whereConditions[] = 'p.payment_date <= ?';
                    $params[] = $hasta;
                }

                $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);

                // Contar total
                $countStmt = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM pagos p
                    JOIN clientes c ON p.cliente_id = c.id
                    $whereClause
                ");
                $countStmt->execute($params);
                $total = $countStmt->fetchColumn();

                // Obtener pagos
                $stmt = $pdo->prepare("
                    SELECT p.id, p.cliente_id, c.name as cliente_nombre,
                           p.amount as monto_total, p.months_paid as meses_pagados,
                           p.num_boleta, p.num_autorizacion, p.notes as nota,
                           p.payment_date as pagado_at, p.created_at, p.updated_at
                    FROM pagos p
                    JOIN clientes c ON p.cliente_id = c.id
                    $whereClause
                    ORDER BY p.payment_date DESC, p.created_at DESC
                    LIMIT $limit OFFSET $offset
                ");
                $stmt->execute($params);
                $pagos = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Agregar detalle vacío a cada pago
                foreach ($pagos as &$pago) {
                    $pago['detalle'] = [];
                }

                $totalPages = ceil($total / $limit);

                echo json_encode([
                    'data' => $pagos,
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'pages' => $totalPages
                ]);
            }
        } else if ($method === 'POST') {
            // POST /api/payments - Crear nuevo pago
            $input = json_decode(file_get_contents('php://input'), true);

            if (!$input || empty($input['cliente_id']) || empty($input['items']) || !is_array($input['items'])) {
                http_response_code(400);
                echo json_encode(['error' => 'cliente_id e items son requeridos']);
                exit;
            }

            // Calcular totales
            $montoTotal = 0;
            $mesesTotal = 0;
            foreach ($input['items'] as $item) {
                $montoTotal += $item['monto'] ?? 0;
                $mesesTotal += $item['meses'] ?? 0;
            }

            // Crear pago principal
            $stmt = $pdo->prepare('
                INSERT INTO pagos (owner_id, cliente_id, amount, months_paid, payment_date, num_boleta, num_autorizacion, notes)
                VALUES (?, ?, ?, ?, CURDATE(), ?, ?, ?)
            ');
            $stmt->execute([
                $userId,
                $input['cliente_id'],
                $montoTotal,
                $mesesTotal,
                $input['num_boleta'] ?? null,
                $input['num_autorizacion'] ?? null,
                $input['nota'] ?? null
            ]);

            $nuevoId = $pdo->lastInsertId();

            // Actualizar fechas de próximo pago de todas las suscripciones activas del cliente
            $stmt = $pdo->prepare('
                UPDATE cliente_suscripciones
                SET next_payment_date = DATE_ADD(next_payment_date, INTERVAL ? MONTH),
                    updated_at = CURRENT_TIMESTAMP
                WHERE owner_id = ? AND cliente_id = ? AND is_active = TRUE
            ');
            $stmt->execute([$mesesTotal, $userId, $input['cliente_id']]);

            // Obtener el pago creado con información del cliente
            $stmt = $pdo->prepare('
                SELECT p.id, p.cliente_id, c.name as cliente_nombre,
                       p.amount as monto_total, p.months_paid as meses_pagados,
                       p.num_boleta, p.num_autorizacion, p.notes as nota,
                       p.payment_date as pagado_at, p.created_at
                FROM pagos p
                JOIN clientes c ON p.cliente_id = c.id
                WHERE p.id = ?
            ');
            $stmt->execute([$nuevoId]);
            $pago = $stmt->fetch(PDO::FETCH_ASSOC);

            // Convertir tipos de datos para coincidir con el frontend
            $pago['id'] = (int)$pago['id'];
            $pago['cliente_id'] = (int)$pago['cliente_id'];
            $pago['monto_total'] = (float)$pago['monto_total'];
            $pago['meses_pagados'] = (int)$pago['meses_pagados'];
            $pago['message'] = 'Pago registrado exitosamente';

            http_response_code(201);
            echo json_encode($pago);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error de servidor: ' . $e->getMessage()]);
    }
    exit;
}

// GET/POST /api/accounts - Gestión de cuentas/apps
if (preg_match('#^/api/accounts(/\d+)?$#', $uri, $matches)) {
    $userId = authenticateUser();
    try {
        $pdo = new PDO(
            'mysql:host=localhost;dbname=gestor_suscripciones;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        if ($method === 'GET') {
            if (isset($matches[1])) {
                // GET /api/accounts/{id} - Obtener cuenta específica
                $cuentaId = (int)substr($matches[1], 1);
                $stmt = $pdo->prepare('
                    SELECT ac.id, ac.owner_id, a.name as app_id, ac.correo, ac.password_correo,
                           ac.password_cuenta, ac.terminacion_tarjeta, ac.apodo_tarjeta,
                           ac.costo_ciclo as costo_mensual, ac.ciclo as ciclo_pago,
                           ac.capacidad as capacidad_usuarios, ac.precio_venta,
                           ac.proximo_pago as fecha_proximo_pago,
                           ac.estado as activa, ac.created_at as fecha_creacion,
                           ac.updated_at as fecha_actualizacion
                    FROM app_cuentas ac
                    JOIN apps a ON ac.app_id = a.id
                    WHERE ac.id = ? AND ac.owner_id = ?
                ');
                $stmt->execute([$cuentaId, $userId]);
                $cuenta = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$cuenta) {
                    http_response_code(404);
                    echo json_encode(['error' => 'Cuenta no encontrada']);
                    exit;
                }

                // Mapear estado a boolean
                $cuenta['activa'] = $cuenta['activa'] === 'activa';
                // Mapear nombre de app a ID del frontend
                $cuenta['app_id'] = mapAppNameToId($cuenta['app_id']);
                // Devolver contraseñas reales (comentado por seguridad si es necesario)
                // $cuenta['password_cuenta'] = '***********';
                // if ($cuenta['password_correo']) {
                //     $cuenta['password_correo'] = '***********';
                // }

                echo json_encode(['account' => $cuenta]);
            } else {
                // GET /api/accounts - Listar cuentas
                $page = (int)($_GET['page'] ?? 1);
                $limit = (int)($_GET['limit'] ?? 20);
                $appId = $_GET['app_id'] ?? '';
                $estado = $_GET['estado'] ?? '';

                $offset = ($page - 1) * $limit;

                // Construir WHERE clause
                $whereConditions = ['ac.owner_id = ?'];
                $params = [$userId];

                if (!empty($appId)) {
                    $whereConditions[] = 'a.name = ?';
                    $params[] = $appId;
                }

                if (!empty($estado)) {
                    $whereConditions[] = 'ac.estado = ?';
                    $params[] = $estado;
                }

                $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);

                // Contar total
                $countStmt = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM app_cuentas ac
                    JOIN apps a ON ac.app_id = a.id
                    $whereClause
                ");
                $countStmt->execute($params);
                $total = $countStmt->fetchColumn();

                // Obtener cuentas
                $stmt = $pdo->prepare("
                    SELECT ac.id, ac.owner_id, a.name as app_id, ac.correo, ac.password_correo,
                           ac.password_cuenta, ac.terminacion_tarjeta, ac.apodo_tarjeta,
                           ac.costo_ciclo as costo_mensual, ac.ciclo as ciclo_pago,
                           ac.capacidad as capacidad_usuarios, ac.precio_venta,
                           ac.proximo_pago as fecha_proximo_pago,
                           ac.estado as activa, ac.created_at as fecha_creacion,
                           ac.updated_at as fecha_actualizacion
                    FROM app_cuentas ac
                    JOIN apps a ON ac.app_id = a.id
                    $whereClause
                    ORDER BY ac.created_at DESC
                    LIMIT $limit OFFSET $offset
                ");
                $stmt->execute($params);
                $cuentas = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Mapear campos para cada cuenta
                foreach ($cuentas as &$cuenta) {
                    $cuenta['activa'] = $cuenta['activa'] === 'activa';
                    // Mapear nombre de app a ID del frontend
                    $cuenta['app_id'] = mapAppNameToId($cuenta['app_id']);
                    // Devolver contraseñas reales (comentado por seguridad si es necesario)
                    // $cuenta['password_cuenta'] = '***********';
                    // if ($cuenta['password_correo']) {
                    //     $cuenta['password_correo'] = '***********';
                    // }
                }

                echo json_encode([
                    'accounts' => $cuentas,
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total
                ]);
            }
        } else if ($method === 'POST') {
            // POST /api/accounts - Crear nueva cuenta
            $input = json_decode(file_get_contents('php://input'), true);

            if (!$input || empty($input['app_id']) || empty($input['correo']) || empty($input['costo_mensual']) || empty($input['password_cuenta'])) {
                http_response_code(400);
                echo json_encode(['error' => 'app_id, correo, costo_mensual y password_cuenta son requeridos']);
                exit;
            }

            // Mapear app_id del frontend a nombres en BD
            $appMapping = [
                'netflix' => 'Netflix',
                'spotify' => 'Spotify',
                'disney' => 'Disney+',
                'amazon-prime' => 'Amazon Prime',
                'hbo-max' => 'HBO Max',
                'youtube-premium' => 'YouTube Premium',
                'apple-music' => 'Apple Music',
                'crunchyroll' => 'Crunchyroll',
                'paramount' => 'Paramount+',
                'otro' => 'Otro'
            ];

            $appName = $appMapping[$input['app_id']] ?? $input['app_id'];

            // Buscar la app por nombre
            $stmt = $pdo->prepare('SELECT id FROM apps WHERE name = ?');
            $stmt->execute([$appName]);
            $app = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$app) {
                // Crear nueva app si no existe
                $stmt = $pdo->prepare('INSERT INTO apps (name, description) VALUES (?, ?)');
                $stmt->execute([$appName, 'App agregada desde API']);
                $appId = $pdo->lastInsertId();
            } else {
                $appId = $app['id'];
            }

            // Crear cuenta
            $stmt = $pdo->prepare('
                INSERT INTO app_cuentas (owner_id, app_id, correo, password_correo, password_cuenta, terminacion_tarjeta, apodo_tarjeta, costo_ciclo, ciclo, capacidad, precio_venta, proximo_pago, estado)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $userId,
                $appId,
                $input['correo'],
                $input['password_correo'] ?? null,
                $input['password_cuenta'] ?? '',
                $input['terminacion_tarjeta'] ?? null,
                $input['apodo_tarjeta'] ?? null,
                $input['costo_mensual'],
                $input['ciclo_pago'] ?? 'mensual',
                $input['capacidad_usuarios'] ?? 1,
                $input['precio_venta'] ?? null,
                $input['fecha_proximo_pago'] ?? date('Y-m-d'),
                'activa'
            ]);

            $nuevoId = $pdo->lastInsertId();

            // Devolver cuenta creada
            $stmt = $pdo->prepare('
                SELECT ac.id, ac.owner_id, a.name as app_id, ac.correo, ac.password_correo,
                       ac.password_cuenta, ac.terminacion_tarjeta, ac.apodo_tarjeta,
                       ac.costo_ciclo as costo_mensual, ac.ciclo as ciclo_pago,
                       ac.capacidad as capacidad_usuarios, ac.precio_venta,
                       ac.proximo_pago as fecha_proximo_pago,
                       ac.estado as activa, ac.created_at as fecha_creacion,
                       ac.updated_at as fecha_actualizacion
                FROM app_cuentas ac
                JOIN apps a ON ac.app_id = a.id
                WHERE ac.id = ?
            ');
            $stmt->execute([$nuevoId]);
            $cuenta = $stmt->fetch(PDO::FETCH_ASSOC);

            $cuenta['activa'] = $cuenta['activa'] === 'activa';
            // Mapear nombre de app a ID del frontend
            $cuenta['app_id'] = mapAppNameToId($cuenta['app_id']);
            // Devolver contraseñas reales (comentado por seguridad si es necesario)
            // $cuenta['password_cuenta'] = '***********';
            // if ($cuenta['password_correo']) {
            //     $cuenta['password_correo'] = '***********';
            // }

            http_response_code(201);
            echo json_encode([
                'account' => $cuenta,
                'message' => 'Cuenta creada exitosamente'
            ]);
        } else if ($method === 'PATCH' && isset($matches[1])) {
            // PATCH /api/accounts/{id} - Actualizar cuenta
            $cuentaId = (int)substr($matches[1], 1);
            $input = json_decode(file_get_contents('php://input'), true);

            if (!$input) {
                http_response_code(400);
                echo json_encode(['error' => 'Datos de actualización requeridos']);
                exit;
            }

            // Construir query de actualización dinámicamente
            $updateFields = [];
            $params = [];

            if (isset($input['correo'])) {
                $updateFields[] = 'correo = ?';
                $params[] = $input['correo'];
            }
            if (isset($input['password_correo'])) {
                $updateFields[] = 'password_correo = ?';
                $params[] = $input['password_correo'];
            }
            if (isset($input['password_cuenta'])) {
                $updateFields[] = 'password_cuenta = ?';
                $params[] = $input['password_cuenta'];
            }
            if (isset($input['terminacion_tarjeta'])) {
                $updateFields[] = 'terminacion_tarjeta = ?';
                $params[] = $input['terminacion_tarjeta'];
            }
            if (isset($input['apodo_tarjeta'])) {
                $updateFields[] = 'apodo_tarjeta = ?';
                $params[] = $input['apodo_tarjeta'];
            }
            if (isset($input['costo_mensual'])) {
                $updateFields[] = 'costo_ciclo = ?';
                $params[] = $input['costo_mensual'];
            }
            if (isset($input['precio_venta'])) {
                $updateFields[] = 'precio_venta = ?';
                $params[] = $input['precio_venta'];
            }
            if (isset($input['ciclo_pago'])) {
                $updateFields[] = 'ciclo = ?';
                $params[] = $input['ciclo_pago'];
            }
            if (isset($input['capacidad_usuarios'])) {
                $updateFields[] = 'capacidad = ?';
                $params[] = $input['capacidad_usuarios'];
            }
            if (isset($input['fecha_proximo_pago'])) {
                $updateFields[] = 'proximo_pago = ?';
                $params[] = $input['fecha_proximo_pago'];
            }
            if (isset($input['activa'])) {
                $updateFields[] = 'estado = ?';
                $params[] = $input['activa'] ? 'activa' : 'pausada';
            }

            if (empty($updateFields)) {
                http_response_code(400);
                echo json_encode(['error' => 'No hay campos para actualizar']);
                exit;
            }

            $params[] = $cuentaId;
            $params[] = $userId;

            // Debug: logging antes del UPDATE
            error_log("UPDATE Query: " . implode(', ', $updateFields) . " - CuentaId: $cuentaId - UserId: $userId");

            $stmt = $pdo->prepare('
                UPDATE app_cuentas
                SET ' . implode(', ', $updateFields) . '
                WHERE id = ? AND owner_id = ?
            ');
            $stmt->execute($params);

            if ($stmt->rowCount() === 0) {
                // Verificar si existe la cuenta pero con otro owner
                $checkStmt = $pdo->prepare('SELECT owner_id FROM app_cuentas WHERE id = ?');
                $checkStmt->execute([$cuentaId]);
                $existingAccount = $checkStmt->fetch();

                if ($existingAccount) {
                    error_log("Account $cuentaId exists but belongs to owner {$existingAccount['owner_id']}, not $userId");
                    http_response_code(403);
                    echo json_encode(['error' => 'No tienes permiso para editar esta cuenta']);
                } else {
                    error_log("Account $cuentaId does not exist");
                    http_response_code(404);
                    echo json_encode(['error' => 'Cuenta no encontrada']);
                }
                exit;
            }

            // Devolver cuenta actualizada
            $stmt = $pdo->prepare('
                SELECT ac.id, ac.owner_id, a.name as app_id, ac.correo, ac.password_correo,
                       ac.password_cuenta, ac.terminacion_tarjeta, ac.apodo_tarjeta,
                       ac.costo_ciclo as costo_mensual, ac.ciclo as ciclo_pago,
                       ac.capacidad as capacidad_usuarios, ac.precio_venta,
                       ac.proximo_pago as fecha_proximo_pago,
                       ac.estado as activa, ac.created_at as fecha_creacion,
                       ac.updated_at as fecha_actualizacion
                FROM app_cuentas ac
                JOIN apps a ON ac.app_id = a.id
                WHERE ac.id = ?
            ');
            $stmt->execute([$cuentaId]);
            $cuenta = $stmt->fetch(PDO::FETCH_ASSOC);

            $cuenta['activa'] = $cuenta['activa'] === 'activa';
            // Mapear nombre de app a ID del frontend
            $cuenta['app_id'] = mapAppNameToId($cuenta['app_id']);

            echo json_encode([
                'account' => $cuenta,
                'message' => 'Cuenta actualizada exitosamente'
            ]);
        } else if ($method === 'DELETE' && isset($matches[1])) {
            // DELETE /api/accounts/{id} - Eliminar cuenta
            $cuentaId = (int)substr($matches[1], 1);

            // Verificar que la cuenta existe y pertenece al usuario
            $stmt = $pdo->prepare('SELECT id FROM app_cuentas WHERE id = ? AND owner_id = ?');
            $stmt->execute([$cuentaId, $userId]);

            if (!$stmt->fetch()) {
                http_response_code(404);
                echo json_encode(['error' => 'Cuenta no encontrada']);
                exit;
            }

            // Eliminar la cuenta
            $stmt = $pdo->prepare('DELETE FROM app_cuentas WHERE id = ? AND owner_id = ?');
            $stmt->execute([$cuentaId, $userId]);

            echo json_encode(['message' => 'Cuenta eliminada exitosamente']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error de servidor: ' . $e->getMessage()]);
    }
    exit;
}

// GET /api/reports/ingresos - Reporte de ingresos
if ($method === 'GET' && $uri === '/api/reports/ingresos') {
    $userId = authenticateUser();

    try {
        $pdo = new PDO(
            'mysql:host=localhost;dbname=gestor_suscripciones;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        // Obtener parámetros
        $desde = $_GET['desde'] ?? '';
        $hasta = $_GET['hasta'] ?? '';
        $appId = $_GET['app_id'] ?? '';
        $clienteId = $_GET['cliente_id'] ?? '';
        $groupBy = $_GET['group_by'] ?? 'none';
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 20);

        if (empty($desde) || empty($hasta)) {
            http_response_code(400);
            echo json_encode(['error' => 'Parámetros desde y hasta son requeridos']);
            exit;
        }

        // Construir WHERE clause
        $whereConditions = ['p.owner_id = ?', 'p.payment_date BETWEEN ? AND ?'];
        $params = [$userId, $desde, $hasta];

        if (!empty($appId)) {
            $whereConditions[] = 'ac.app_id = ?';
            $params[] = $appId;
        }

        if (!empty($clienteId)) {
            $whereConditions[] = 'p.cliente_id = ?';
            $params[] = $clienteId;
        }

        $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);

        if ($groupBy === 'none') {
            // Reporte detallado con paginación
            $offset = ($page - 1) * $limit;

            // Contar total
            $countStmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM pagos p
                JOIN clientes c ON p.cliente_id = c.id
                LEFT JOIN cliente_suscripciones cs ON c.id = cs.cliente_id
                LEFT JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
                LEFT JOIN apps a ON ac.app_id = a.id
                $whereClause
            ");
            $countStmt->execute($params);
            $total = $countStmt->fetchColumn();

            // Obtener datos detallados
            $stmt = $pdo->prepare("
                SELECT p.id as pago_id, p.payment_date as pagado_at,
                       p.cliente_id, c.name as cliente_nombre,
                       COALESCE(a.name, 'N/A') as app,
                       COALESCE(ac.correo, 'N/A') as correo,
                       p.months_paid as meses, p.amount as monto,
                       p.num_boleta, p.num_autorizacion
                FROM pagos p
                JOIN clientes c ON p.cliente_id = c.id
                LEFT JOIN cliente_suscripciones cs ON c.id = cs.cliente_id
                LEFT JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
                LEFT JOIN apps a ON ac.app_id = a.id
                $whereClause
                ORDER BY p.payment_date DESC
                LIMIT $limit OFFSET $offset
            ");
            $stmt->execute($params);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Calcular totales
            $totalsStmt = $pdo->prepare("
                SELECT COUNT(*) as registros, COALESCE(SUM(p.amount), 0) as monto_total
                FROM pagos p
                JOIN clientes c ON p.cliente_id = c.id
                LEFT JOIN cliente_suscripciones cs ON c.id = cs.cliente_id
                LEFT JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
                LEFT JOIN apps a ON ac.app_id = a.id
                $whereClause
            ");
            $totalsStmt->execute($params);
            $totales = $totalsStmt->fetch(PDO::FETCH_ASSOC);

            $response = [
                'filtros' => [
                    'desde' => $desde,
                    'hasta' => $hasta,
                    'app_id' => $appId ? (int)$appId : null,
                    'cliente_id' => $clienteId ? (int)$clienteId : null,
                    'group_by' => $groupBy
                ],
                'data' => $data,
                'totales' => $totales,
                'page' => $page,
                'limit' => $limit,
                'total' => $total
            ];
        } elseif ($groupBy === 'day') {
            // Agrupado por día
            $stmt = $pdo->prepare("
                SELECT p.payment_date as fecha,
                       COUNT(*) as registros,
                       COALESCE(SUM(p.amount), 0) as monto_total
                FROM pagos p
                JOIN clientes c ON p.cliente_id = c.id
                LEFT JOIN cliente_suscripciones cs ON c.id = cs.cliente_id
                LEFT JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
                LEFT JOIN apps a ON ac.app_id = a.id
                $whereClause
                GROUP BY p.payment_date
                ORDER BY p.payment_date DESC
            ");
            $stmt->execute($params);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Calcular totales generales
            $totalsStmt = $pdo->prepare("
                SELECT COUNT(*) as registros, COALESCE(SUM(p.amount), 0) as monto_total
                FROM pagos p
                JOIN clientes c ON p.cliente_id = c.id
                LEFT JOIN cliente_suscripciones cs ON c.id = cs.cliente_id
                LEFT JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
                LEFT JOIN apps a ON ac.app_id = a.id
                $whereClause
            ");
            $totalsStmt->execute($params);
            $totales = $totalsStmt->fetch(PDO::FETCH_ASSOC);

            $response = [
                'filtros' => [
                    'desde' => $desde,
                    'hasta' => $hasta,
                    'app_id' => $appId ? (int)$appId : null,
                    'cliente_id' => $clienteId ? (int)$clienteId : null,
                    'group_by' => $groupBy
                ],
                'data' => $data,
                'totales' => $totales
            ];
        } elseif ($groupBy === 'app') {
            // Agrupado por app
            $stmt = $pdo->prepare("
                SELECT COALESCE(a.name, 'Sin App') as app,
                       COUNT(*) as registros,
                       COALESCE(SUM(p.amount), 0) as monto_total
                FROM pagos p
                JOIN clientes c ON p.cliente_id = c.id
                LEFT JOIN cliente_suscripciones cs ON c.id = cs.cliente_id
                LEFT JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
                LEFT JOIN apps a ON ac.app_id = a.id
                $whereClause
                GROUP BY a.name
                ORDER BY monto_total DESC
            ");
            $stmt->execute($params);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Calcular totales generales
            $totalsStmt = $pdo->prepare("
                SELECT COUNT(*) as registros, COALESCE(SUM(p.amount), 0) as monto_total
                FROM pagos p
                JOIN clientes c ON p.cliente_id = c.id
                LEFT JOIN cliente_suscripciones cs ON c.id = cs.cliente_id
                LEFT JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
                LEFT JOIN apps a ON ac.app_id = a.id
                $whereClause
            ");
            $totalsStmt->execute($params);
            $totales = $totalsStmt->fetch(PDO::FETCH_ASSOC);

            $response = [
                'filtros' => [
                    'desde' => $desde,
                    'hasta' => $hasta,
                    'app_id' => $appId ? (int)$appId : null,
                    'cliente_id' => $clienteId ? (int)$clienteId : null,
                    'group_by' => $groupBy
                ],
                'data' => $data,
                'totales' => $totales
            ];
        } elseif ($groupBy === 'cliente') {
            // Agrupado por cliente
            $stmt = $pdo->prepare("
                SELECT c.name as cliente_nombre,
                       COUNT(*) as registros,
                       COALESCE(SUM(p.amount), 0) as monto_total
                FROM pagos p
                JOIN clientes c ON p.cliente_id = c.id
                LEFT JOIN cliente_suscripciones cs ON c.id = cs.cliente_id
                LEFT JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
                LEFT JOIN apps a ON ac.app_id = a.id
                $whereClause
                GROUP BY c.id, c.name
                ORDER BY monto_total DESC
            ");
            $stmt->execute($params);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Calcular totales generales
            $totalsStmt = $pdo->prepare("
                SELECT COUNT(*) as registros, COALESCE(SUM(p.amount), 0) as monto_total
                FROM pagos p
                JOIN clientes c ON p.cliente_id = c.id
                LEFT JOIN cliente_suscripciones cs ON c.id = cs.cliente_id
                LEFT JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
                LEFT JOIN apps a ON ac.app_id = a.id
                $whereClause
            ");
            $totalsStmt->execute($params);
            $totales = $totalsStmt->fetch(PDO::FETCH_ASSOC);

            $response = [
                'filtros' => [
                    'desde' => $desde,
                    'hasta' => $hasta,
                    'app_id' => $appId ? (int)$appId : null,
                    'cliente_id' => $clienteId ? (int)$clienteId : null,
                    'group_by' => $groupBy
                ],
                'data' => $data,
                'totales' => $totales
            ];
        }

        echo json_encode($response);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error de servidor: ' . $e->getMessage()]);
    }
    exit;
}

// GET /api/reports/morosos - Reporte de clientes morosos
if ($method === 'GET' && $uri === '/api/reports/morosos') {
    $userId = authenticateUser();

    try {
        $pdo = new PDO(
            'mysql:host=localhost;dbname=gestor_suscripciones;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        // Parámetros de filtro
        $minDiasAtraso = (int)($_GET['min_dias_atraso'] ?? 1); // Mínimo 1 día de atraso
        $maxDiasAtraso = $_GET['max_dias_atraso'] ?? null;
        $appId = $_GET['app_id'] ?? '';
        $soloActivos = $_GET['solo_activos'] ?? 'true';

        // Construir WHERE clause
        $whereConditions = [
            'cs.owner_id = ?',
            'cs.is_active = 1',
            'cs.next_payment_date < CURDATE()',
            'DATEDIFF(CURDATE(), cs.next_payment_date) >= ?'
        ];
        $params = [$userId, $minDiasAtraso];

        if ($maxDiasAtraso !== null && $maxDiasAtraso !== '') {
            $whereConditions[] = 'DATEDIFF(CURDATE(), cs.next_payment_date) <= ?';
            $params[] = (int)$maxDiasAtraso;
        }

        if (!empty($appId)) {
            $whereConditions[] = 'a.id = ?';
            $params[] = $appId;
        }

        if ($soloActivos === 'true') {
            $whereConditions[] = 'c.is_active = 1';
        }

        $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);

        // Consulta principal - Clientes morosos con detalles
        $stmt = $pdo->prepare("
            SELECT
                c.id as cliente_id,
                c.name as cliente_nombre,
                c.phone as telefono,
                COUNT(DISTINCT cs.id) as suscripciones_vencidas,
                MIN(cs.next_payment_date) as fecha_vencimiento_mas_antigua,
                MAX(DATEDIFF(CURDATE(), cs.next_payment_date)) as dias_atraso_maximo,
                SUM(cs.monthly_price) as monto_mensual_total,
                SUM(cs.monthly_price * DATEDIFF(CURDATE(), cs.next_payment_date)) as deuda_estimada,
                GROUP_CONCAT(
                    DISTINCT CONCAT(a.name, ' (', DATEDIFF(CURDATE(), cs.next_payment_date), ' días)')
                    ORDER BY DATEDIFF(CURDATE(), cs.next_payment_date) DESC
                    SEPARATOR ', '
                ) as apps_morosas
            FROM cliente_suscripciones cs
            JOIN clientes c ON cs.cliente_id = c.id
            JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
            JOIN apps a ON ac.app_id = a.id
            $whereClause
            GROUP BY c.id, c.name, c.phone
            ORDER BY dias_atraso_maximo DESC, deuda_estimada DESC
        ");

        $stmt->execute($params);
        $clientesMorosos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Calcular totales y estadísticas
        $totalesStmt = $pdo->prepare("
            SELECT
                COUNT(DISTINCT c.id) as total_clientes_morosos,
                COUNT(cs.id) as total_suscripciones_vencidas,
                AVG(DATEDIFF(CURDATE(), cs.next_payment_date)) as promedio_dias_atraso,
                SUM(cs.monthly_price) as monto_mensual_afectado,
                SUM(cs.monthly_price * DATEDIFF(CURDATE(), cs.next_payment_date)) as deuda_total_estimada
            FROM cliente_suscripciones cs
            JOIN clientes c ON cs.cliente_id = c.id
            JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
            JOIN apps a ON ac.app_id = a.id
            $whereClause
        ");

        $totalesStmt->execute($params);
        $totales = $totalesStmt->fetch(PDO::FETCH_ASSOC);

        // Estadísticas por app
        $appStatsStmt = $pdo->prepare("
            SELECT
                a.name as app_nombre,
                COUNT(DISTINCT c.id) as clientes_morosos,
                COUNT(cs.id) as suscripciones_vencidas,
                AVG(DATEDIFF(CURDATE(), cs.next_payment_date)) as promedio_dias_atraso,
                SUM(cs.monthly_price) as monto_mensual_perdido,
                SUM(cs.monthly_price * DATEDIFF(CURDATE(), cs.next_payment_date)) as deuda_estimada_por_app
            FROM cliente_suscripciones cs
            JOIN clientes c ON cs.cliente_id = c.id
            JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
            JOIN apps a ON ac.app_id = a.id
            $whereClause
            GROUP BY a.id, a.name
            ORDER BY deuda_estimada_por_app DESC
        ");

        $appStatsStmt->execute($params);
        $estadisticasPorApp = $appStatsStmt->fetchAll(PDO::FETCH_ASSOC);

        // Distribución por rangos de días
        $rangosDiasStmt = $pdo->prepare("
            SELECT
                CASE
                    WHEN DATEDIFF(CURDATE(), cs.next_payment_date) BETWEEN 1 AND 7 THEN '1-7 días'
                    WHEN DATEDIFF(CURDATE(), cs.next_payment_date) BETWEEN 8 AND 15 THEN '8-15 días'
                    WHEN DATEDIFF(CURDATE(), cs.next_payment_date) BETWEEN 16 AND 30 THEN '16-30 días'
                    WHEN DATEDIFF(CURDATE(), cs.next_payment_date) BETWEEN 31 AND 60 THEN '31-60 días'
                    ELSE 'Más de 60 días'
                END as rango_dias,
                COUNT(DISTINCT c.id) as clientes,
                COUNT(cs.id) as suscripciones,
                SUM(cs.monthly_price * DATEDIFF(CURDATE(), cs.next_payment_date)) as deuda_estimada
            FROM cliente_suscripciones cs
            JOIN clientes c ON cs.cliente_id = c.id
            JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
            JOIN apps a ON ac.app_id = a.id
            $whereClause
            GROUP BY CASE
                WHEN DATEDIFF(CURDATE(), cs.next_payment_date) BETWEEN 1 AND 7 THEN '1-7 días'
                WHEN DATEDIFF(CURDATE(), cs.next_payment_date) BETWEEN 8 AND 15 THEN '8-15 días'
                WHEN DATEDIFF(CURDATE(), cs.next_payment_date) BETWEEN 16 AND 30 THEN '16-30 días'
                WHEN DATEDIFF(CURDATE(), cs.next_payment_date) BETWEEN 31 AND 60 THEN '31-60 días'
                ELSE 'Más de 60 días'
            END
            ORDER BY MIN(DATEDIFF(CURDATE(), cs.next_payment_date))
        ");

        $rangosDiasStmt->execute($params);
        $distribucionRangos = $rangosDiasStmt->fetchAll(PDO::FETCH_ASSOC);

        // Formatear datos para mejor presentación
        foreach ($clientesMorosos as &$cliente) {
            $cliente['cliente_id'] = (int)$cliente['cliente_id'];
            $cliente['suscripciones_vencidas'] = (int)$cliente['suscripciones_vencidas'];
            $cliente['dias_atraso_maximo'] = (int)$cliente['dias_atraso_maximo'];
            $cliente['monto_mensual_total'] = (float)$cliente['monto_mensual_total'];
            $cliente['deuda_estimada'] = (float)$cliente['deuda_estimada'];
        }

        foreach ($estadisticasPorApp as &$appStat) {
            $appStat['clientes_morosos'] = (int)$appStat['clientes_morosos'];
            $appStat['suscripciones_vencidas'] = (int)$appStat['suscripciones_vencidas'];
            $appStat['promedio_dias_atraso'] = round((float)$appStat['promedio_dias_atraso'], 1);
            $appStat['monto_mensual_perdido'] = (float)$appStat['monto_mensual_perdido'];
            $appStat['deuda_estimada_por_app'] = (float)$appStat['deuda_estimada_por_app'];
        }

        foreach ($distribucionRangos as &$rango) {
            $rango['clientes'] = (int)$rango['clientes'];
            $rango['suscripciones'] = (int)$rango['suscripciones'];
            $rango['deuda_estimada'] = (float)$rango['deuda_estimada'];
        }

        // Formatear totales
        $totales['total_clientes_morosos'] = (int)$totales['total_clientes_morosos'];
        $totales['total_suscripciones_vencidas'] = (int)$totales['total_suscripciones_vencidas'];
        $totales['promedio_dias_atraso'] = round((float)$totales['promedio_dias_atraso'], 1);
        $totales['monto_mensual_afectado'] = (float)$totales['monto_mensual_afectado'];
        $totales['deuda_total_estimada'] = (float)$totales['deuda_total_estimada'];

        $response = [
            'filtros' => [
                'min_dias_atraso' => $minDiasAtraso,
                'max_dias_atraso' => $maxDiasAtraso ? (int)$maxDiasAtraso : null,
                'app_id' => $appId ? (int)$appId : null,
                'solo_activos' => $soloActivos === 'true',
                'fecha_consulta' => date('Y-m-d')
            ],
            'clientes_morosos' => $clientesMorosos,
            'totales' => $totales,
            'estadisticas_por_app' => $estadisticasPorApp,
            'distribucion_rangos' => $distribucionRangos
        ];

        echo json_encode($response);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error de servidor: ' . $e->getMessage()]);
    }
    exit;
}

// GET/PUT /api/settings - Gestión de configuraciones del usuario
if (preg_match('#^/api/settings(/[a-zA-Z_]+)?$#', $uri, $matches)) {
    $userId = authenticateUser();

    try {
        $pdo = new PDO(
            'mysql:host=localhost;dbname=gestor_suscripciones;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        if ($method === 'GET') {
            // GET /api/settings - Obtener todas las configuraciones
            // GET /api/settings/{key} - Obtener configuración específica

            $settingKey = isset($matches[1]) ? substr($matches[1], 1) : null;

            if ($settingKey) {
                // Obtener configuración específica
                $stmt = $pdo->prepare('
                    SELECT setting_value
                    FROM user_settings
                    WHERE user_id = ? AND setting_key = ?
                ');
                $stmt->execute([$userId, $settingKey]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$result) {
                    http_response_code(404);
                    echo json_encode(['error' => 'Configuración no encontrada']);
                    exit;
                }

                echo json_encode(json_decode($result['setting_value'], true));
            } else {
                // Obtener todas las configuraciones
                $stmt = $pdo->prepare('
                    SELECT u.id, u.name, u.email, us.setting_key, us.setting_value
                    FROM users u
                    LEFT JOIN user_settings us ON u.id = us.user_id
                    WHERE u.id = ?
                ');
                $stmt->execute([$userId]);
                $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (empty($results)) {
                    http_response_code(404);
                    echo json_encode(['error' => 'Usuario no encontrado']);
                    exit;
                }

                // Estructurar respuesta
                $userInfo = $results[0];
                $settings = [
                    'perfil' => [
                        'id' => (int)$userInfo['id'],
                        'nombre' => $userInfo['name'],
                        'email' => $userInfo['email'],
                        'telefono' => '',
                        'empresa' => '',
                        'cargo' => ''
                    ],
                    'regional' => [
                        'moneda' => 'GTQ',
                        'zona_horaria' => 'America/Guatemala',
                        'formato_fecha' => 'DD/MM/YYYY',
                        'idioma' => 'es'
                    ],
                    'notificaciones' => [
                        'email_pagos_vencidos' => true,
                        'email_recordatorios' => true,
                        'push_notifications' => false,
                        'recordatorio_dias_previos' => 3
                    ],
                    'seguridad' => [
                        'two_factor_enabled' => false,
                        'session_timeout' => 120,
                        'password_last_changed' => date('Y-m-d H:i:s')
                    ],
                    'apariencia' => [
                        'tema' => 'oscuro',
                        'color_primario' => '#3B82F6',
                        'sidebar_collapsed' => false
                    ]
                ];

                // Sobrescribir con configuraciones guardadas
                foreach ($results as $row) {
                    if ($row['setting_key'] && $row['setting_value']) {
                        $key = $row['setting_key'];
                        $value = json_decode($row['setting_value'], true);

                        if ($key === 'perfil') {
                            $settings['perfil'] = array_merge($settings['perfil'], $value);
                        } else {
                            $settings[$key] = $value;
                        }
                    }
                }

                echo json_encode($settings);
            }
        } else if ($method === 'PUT') {
            // PUT /api/settings/{key} - Actualizar configuración específica

            $settingKey = isset($matches[1]) ? substr($matches[1], 1) : null;

            if (!$settingKey) {
                http_response_code(400);
                echo json_encode(['error' => 'Clave de configuración requerida']);
                exit;
            }

            $input = json_decode(file_get_contents('php://input'), true);

            if (!$input) {
                http_response_code(400);
                echo json_encode(['error' => 'Datos de configuración requeridos']);
                exit;
            }

            // Validar claves de configuración permitidas
            $allowedKeys = ['perfil', 'regional', 'notificaciones', 'seguridad', 'apariencia'];
            if (!in_array($settingKey, $allowedKeys)) {
                http_response_code(400);
                echo json_encode(['error' => 'Clave de configuración no válida']);
                exit;
            }

            // Manejo especial para perfil (actualizar tabla users también)
            if ($settingKey === 'perfil') {
                // Actualizar tabla users si es necesario
                if (isset($input['nombre']) || isset($input['email'])) {
                    $userUpdate = [];
                    $userParams = [];

                    if (isset($input['nombre'])) {
                        $userUpdate[] = 'name = ?';
                        $userParams[] = $input['nombre'];
                    }

                    if (isset($input['email'])) {
                        $userUpdate[] = 'email = ?';
                        $userParams[] = $input['email'];
                    }

                    if (!empty($userUpdate)) {
                        $userParams[] = $userId;
                        $userSql = 'UPDATE users SET ' . implode(', ', $userUpdate) . ' WHERE id = ?';
                        $userStmt = $pdo->prepare($userSql);
                        $userStmt->execute($userParams);
                    }
                }

                // Guardar solo campos adicionales del perfil
                $profileSettings = [];
                $additionalFields = ['telefono', 'empresa', 'cargo'];
                foreach ($additionalFields as $field) {
                    if (isset($input[$field])) {
                        $profileSettings[$field] = $input[$field];
                    }
                }

                if (!empty($profileSettings)) {
                    $input = $profileSettings;
                }
            }

            // Insertar o actualizar configuración
            $stmt = $pdo->prepare('
                INSERT INTO user_settings (user_id, setting_key, setting_value)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                setting_value = VALUES(setting_value),
                updated_at = CURRENT_TIMESTAMP
            ');

            $stmt->execute([$userId, $settingKey, json_encode($input)]);

            http_response_code(200);
            echo json_encode([
                'message' => 'Configuración actualizada exitosamente',
                'setting_key' => $settingKey,
                'data' => $input
            ]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error de servidor: ' . $e->getMessage()]);
    }
    exit;
}

// POST /api/auth/change-password - Cambiar contraseña
if ($method === 'POST' && $uri === '/api/auth/change-password') {
    $userId = authenticateUser();

    try {
        $pdo = new PDO(
            'mysql:host=localhost;dbname=gestor_suscripciones;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input || empty($input['current_password']) || empty($input['new_password'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Contraseña actual y nueva son requeridas']);
            exit;
        }

        // Validar contraseña actual
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($input['current_password'], $user['password_hash'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Contraseña actual incorrecta']);
            exit;
        }

        // Validar nueva contraseña
        if (strlen($input['new_password']) < 6) {
            http_response_code(400);
            echo json_encode(['error' => 'La nueva contraseña debe tener al menos 6 caracteres']);
            exit;
        }

        // Actualizar contraseña
        $newHash = password_hash($input['new_password'], PASSWORD_BCRYPT);
        $stmt = $pdo->prepare('
            UPDATE users
            SET password_hash = ?, updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ');
        $stmt->execute([$newHash, $userId]);

        // Actualizar configuración de seguridad
        $stmt = $pdo->prepare('
            INSERT INTO user_settings (user_id, setting_key, setting_value)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE
            setting_value = JSON_SET(setting_value, "$.password_last_changed", ?),
            updated_at = CURRENT_TIMESTAMP
        ');

        $now = date('Y-m-d H:i:s');
        $securityUpdate = json_encode(['password_last_changed' => $now]);
        $stmt->execute([$userId, 'seguridad', $securityUpdate, $now]);

        echo json_encode([
            'message' => 'Contraseña actualizada exitosamente',
            'password_changed_at' => $now
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error de servidor: ' . $e->getMessage()]);
    }
    exit;
}

// POST /api/auth/forgot-password - Solicitar recuperación de contraseña
if ($method === 'POST' && $uri === '/api/auth/forgot-password') {
    try {
        $pdo = new PDO(
            'mysql:host=localhost;dbname=gestor_suscripciones;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input || empty($input['email'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Email es requerido']);
            exit;
        }

        // Verificar si el usuario existe
        $stmt = $pdo->prepare('SELECT id, name FROM users WHERE email = ?');
        $stmt->execute([$input['email']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            // Por seguridad, siempre devolver éxito aunque el usuario no exista
            echo json_encode(['message' => 'Si el email existe, recibirás instrucciones para recuperar tu contraseña']);
            exit;
        }

        // Generar token de recuperación
        $resetToken = bin2hex(random_bytes(32));
        $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

        // Crear tabla de tokens si no existe
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS password_reset_tokens (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                token VARCHAR(64) NOT NULL,
                expires_at DATETIME NOT NULL,
                used BOOLEAN DEFAULT FALSE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                INDEX (token),
                INDEX (expires_at)
            )
        ');

        // Invalidar tokens anteriores
        $stmt = $pdo->prepare('UPDATE password_reset_tokens SET used = TRUE WHERE user_id = ? AND used = FALSE');
        $stmt->execute([$user['id']]);

        // Insertar nuevo token
        $stmt = $pdo->prepare('INSERT INTO password_reset_tokens (user_id, token, expires_at) VALUES (?, ?, ?)');
        $stmt->execute([$user['id'], $resetToken, $expiry]);

        // TODO: Enviar email con el token (por ahora lo devolvemos en la respuesta para testing)
        echo json_encode([
            'message' => 'Si el email existe, recibirás instrucciones para recuperar tu contraseña',
            'reset_token' => $resetToken, // Solo para desarrollo - remover en producción
            'expires_at' => $expiry
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error de servidor: ' . $e->getMessage()]);
    }
    exit;
}

// POST /api/auth/reset-password - Resetear contraseña con token
if ($method === 'POST' && $uri === '/api/auth/reset-password') {
    try {
        $pdo = new PDO(
            'mysql:host=localhost;dbname=gestor_suscripciones;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input || empty($input['token']) || empty($input['new_password'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Token y nueva contraseña son requeridos']);
            exit;
        }

        // Validar token
        $stmt = $pdo->prepare('
            SELECT prt.user_id, u.email
            FROM password_reset_tokens prt
            JOIN users u ON prt.user_id = u.id
            WHERE prt.token = ? AND prt.expires_at > NOW() AND prt.used = FALSE
        ');
        $stmt->execute([$input['token']]);
        $tokenData = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$tokenData) {
            http_response_code(400);
            echo json_encode(['error' => 'Token inválido o expirado']);
            exit;
        }

        // Validar nueva contraseña
        if (strlen($input['new_password']) < 6) {
            http_response_code(400);
            echo json_encode(['error' => 'La nueva contraseña debe tener al menos 6 caracteres']);
            exit;
        }

        // Actualizar contraseña
        $newHash = password_hash($input['new_password'], PASSWORD_BCRYPT);
        $stmt = $pdo->prepare('
            UPDATE users
            SET password_hash = ?, updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ');
        $stmt->execute([$newHash, $tokenData['user_id']]);

        // Marcar token como usado
        $stmt = $pdo->prepare('UPDATE password_reset_tokens SET used = TRUE WHERE token = ?');
        $stmt->execute([$input['token']]);

        echo json_encode(['message' => 'Contraseña restablecida exitosamente']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error de servidor: ' . $e->getMessage()]);
    }
    exit;
}

// GET/POST/PUT /api/notifications - Gestión de notificaciones
if (preg_match('#^/api/notifications(/\d+)?(/mark-read)?$#', $uri, $matches)) {
    $userId = authenticateUser();

    try {
        $pdo = new PDO(
            'mysql:host=localhost;dbname=gestor_suscripciones;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        if ($method === 'GET') {
            // GET /api/notifications - Listar notificaciones
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 20);
            $unreadOnly = isset($_GET['unread_only']) && $_GET['unread_only'] === 'true';
            $offset = ($page - 1) * $limit;

            $whereClause = 'WHERE user_id = ?';
            $params = [$userId];

            if ($unreadOnly) {
                $whereClause .= ' AND is_read = FALSE';
            }

            // Contar total
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications $whereClause");
            $countStmt->execute($params);
            $total = $countStmt->fetchColumn();

            // Obtener notificaciones
            $stmt = $pdo->prepare("
                SELECT id, type, title, message, data, is_read, priority, created_at, read_at
                FROM notifications
                $whereClause
                ORDER BY created_at DESC
                LIMIT $limit OFFSET $offset
            ");
            $stmt->execute($params);
            $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Formatear datos
            foreach ($notifications as &$notification) {
                $notification['id'] = (int)$notification['id'];
                $notification['is_read'] = (bool)$notification['is_read'];
                $notification['data'] = $notification['data'] ? json_decode($notification['data'], true) : null;
            }

            // Contar no leídas
            $unreadStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE');
            $unreadStmt->execute([$userId]);
            $unreadCount = $unreadStmt->fetchColumn();

            echo json_encode([
                'notifications' => $notifications,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => (int)$total,
                    'pages' => ceil($total / $limit)
                ],
                'unread_count' => (int)$unreadCount
            ]);
        } else if ($method === 'PUT' && isset($matches[1]) && isset($matches[2])) {
            // PUT /api/notifications/{id}/mark-read - Marcar como leída
            $notificationId = (int)substr($matches[1], 1);

            $stmt = $pdo->prepare('
                UPDATE notifications
                SET is_read = TRUE, read_at = CURRENT_TIMESTAMP
                WHERE id = ? AND user_id = ?
            ');
            $stmt->execute([$notificationId, $userId]);

            if ($stmt->rowCount() > 0) {
                echo json_encode(['message' => 'Notificación marcada como leída']);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Notificación no encontrada']);
            }
        } else if ($method === 'PUT' && $uri === '/api/notifications/mark-all-read') {
            // PUT /api/notifications/mark-all-read - Marcar todas como leídas
            $stmt = $pdo->prepare('
                UPDATE notifications
                SET is_read = TRUE, read_at = CURRENT_TIMESTAMP
                WHERE user_id = ? AND is_read = FALSE
            ');
            $stmt->execute([$userId]);

            echo json_encode([
                'message' => 'Todas las notificaciones han sido marcadas como leídas',
                'updated_count' => $stmt->rowCount()
            ]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error de servidor: ' . $e->getMessage()]);
    }
    exit;
}

// POST /api/push/subscribe - Suscribirse a notificaciones push
if ($method === 'POST' && $uri === '/api/push/subscribe') {
    error_log("🔔 Push subscribe called - Method: $method, URI: $uri");

    $headers = getallheaders();
    error_log("🔔 Headers: " . json_encode($headers));

    $userId = authenticateUser();

    error_log("🔔 User authenticated: $userId");

    try {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input || !isset($input['endpoint'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Datos de suscripción inválidos']);
            exit;
        }

        // Validar estructura de suscripción
        $subscription = [
            'endpoint' => $input['endpoint'],
            'keys' => [
                'p256dh' => $input['keys']['p256dh'] ?? null,
                'auth' => $input['keys']['auth'] ?? null
            ]
        ];

        if (!$subscription['keys']['p256dh'] || !$subscription['keys']['auth']) {
            http_response_code(400);
            echo json_encode(['error' => 'Claves de suscripción faltantes']);
            exit;
        }

        $pdo = new PDO(
            'mysql:host=localhost;dbname=gestor_suscripciones;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        // Verificar si ya existe una suscripción para este usuario y endpoint
        $stmt = $pdo->prepare("
            SELECT id FROM push_subscriptions
            WHERE user_id = :user_id AND endpoint = :endpoint
        ");
        $stmt->execute([
            ':user_id' => $userId,
            ':endpoint' => $subscription['endpoint']
        ]);

        if ($stmt->fetch()) {
            // Ya existe, actualizar
            $stmt = $pdo->prepare("
                UPDATE push_subscriptions
                SET p256dh_key = :p256dh, auth_key = :auth, updated_at = NOW()
                WHERE user_id = :user_id AND endpoint = :endpoint
            ");
        } else {
            // Nueva suscripción
            $stmt = $pdo->prepare("
                INSERT INTO push_subscriptions
                (user_id, endpoint, p256dh_key, auth_key, created_at, updated_at)
                VALUES (:user_id, :endpoint, :p256dh, :auth, NOW(), NOW())
            ");
        }

        $stmt->execute([
            ':user_id' => $userId,
            ':endpoint' => $subscription['endpoint'],
            ':p256dh' => $subscription['keys']['p256dh'],
            ':auth' => $subscription['keys']['auth']
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Suscripción guardada exitosamente',
            'user_id' => $userId
        ]);
    } catch (Exception $e) {
        error_log("Error en push subscribe: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Error interno del servidor']);
    }
    exit;
}

// POST /api/push/test2 - Enviar notificación de prueba (nuevo)
if ($method === 'POST' && $uri === '/api/push/test2') {
    error_log("🚀 NUEVO Push test2 called - Method: $method, URI: $uri");

    $headers = getallheaders();
    error_log("🚀 Headers: " . json_encode($headers));

    $userId = authenticateUser();

    error_log("🚀 User authenticated: $userId");

    try {
        error_log("🚀 NUEVO: Entrando al try block del push test2");

        // Leer el cuerpo de la petición
        $requestBody = file_get_contents('php://input');
        $data = json_decode($requestBody, true);

        error_log("🚀 NUEVO: Datos recibidos: " . $requestBody);

        // Verificar que tenemos los datos necesarios
        if (!$data || !isset($data['subscription'])) {
            throw new Exception("Datos de suscripción no encontrados en la petición");
        }

        error_log("🚀 NUEVO: Suscripción encontrada en los datos");

        // Cargar PushNotificationService
        require_once __DIR__ . '/../src/services/PushNotificationService.php';
        $pushService = new PushNotificationService();

        error_log("🚀 NUEVO: PushNotificationService cargado");

        // Preparar el mensaje de prueba
        $testMessage = [
            'title' => '🚀 Nueva Notificación de Prueba',
            'body' => 'Probando el nuevo endpoint de notificaciones',
            'tipo' => 'test',
            'url' => '/dashboard',
            'icon' => '/favicon.ico'
        ];

        // Enviar la notificación usando el servicio
        $result = $pushService->sendToUser($userId, $testMessage);

        error_log("🚀 NUEVO: Resultado del envío: " . json_encode($result));

        if ($result['success']) {
            echo json_encode([
                'success' => true,
                'message' => 'Notificación enviada con nuevo endpoint',
                'user_id' => $userId,
                'sent_count' => $result['sent_count'],
                'total_count' => $result['total_count']
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'Error enviando notificación: ' . ($result['error'] ?? 'Error desconocido'),
                'user_id' => $userId
            ]);
        }
    } catch (Exception $e) {
        error_log("🚀 Error en push test2: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Error interno del servidor: ' . $e->getMessage()]);
    }
    exit;
}

// POST /api/push/test - Enviar notificación de prueba (original)
if ($method === 'POST' && $uri === '/api/push/test') {
    error_log("🧪 Push test called - Method: $method, URI: $uri");

    $headers = getallheaders();
    error_log("🧪 Headers: " . json_encode($headers));

    $userId = authenticateUser();

    error_log("🧪 User authenticated: $userId");

    try {
        error_log("DEBUG: Entrando al try block del push test");

        // Leer el cuerpo de la petición
        $requestBody = file_get_contents('php://input');
        $data = json_decode($requestBody, true);

        error_log("DEBUG: Datos recibidos: " . $requestBody);
        error_log("DEBUG: Usuario autenticado: $userId");

        // Verificar que tenemos los datos necesarios
        if (!$data || !isset($data['subscription'])) {
            throw new Exception("Datos de suscripción no encontrados en la petición");
        }

        error_log("DEBUG: Suscripción encontrada en los datos");

        // Ahora vamos a enviar la notificación REAL usando PushNotificationService
        error_log("DEBUG: [NUEVO CODIGO " . date('H:i:s') . "] Cargando PushNotificationService");

        require_once __DIR__ . '/../src/services/PushNotificationService.php';
        $pushService = new PushNotificationService();

        // Preparar el mensaje de prueba
        $testMessage = [
            'title' => '🧪 Notificación de Prueba',
            'body' => 'Las notificaciones push están funcionando correctamente',
            'tipo' => 'test',
            'url' => '/dashboard',
            'icon' => '/favicon.ico'
        ];

        error_log("DEBUG: Enviando notificación real al usuario $userId");

        // Enviar la notificación usando el servicio
        $result = $pushService->sendToUser($userId, $testMessage);

        error_log("DEBUG: Resultado del envío: " . json_encode($result));

        if ($result['success']) {
            echo json_encode([
                'success' => true,
                'message' => 'Notificación de prueba enviada correctamente',
                'user_id' => $userId,
                'sent_count' => $result['sent_count'],
                'total_count' => $result['total_count'],
                'debug' => 'Real notification sent via PushNotificationService'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'Error enviando notificación: ' . ($result['error'] ?? 'Error desconocido'),
                'user_id' => $userId,
                'debug' => 'PushNotificationService failed'
            ]);
        }

        error_log("DEBUG: Respuesta enviada exitosamente");
    } catch (Exception $e) {
        error_log("Error en push test: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Error interno del servidor: ' . $e->getMessage()]);
    }
    exit;
}

// GET /api/system/health - Estado del sistema
if ($method === 'GET' && $uri === '/api/system/health') {
    $userId = authenticateUser();

    try {
        $pdo = new PDO(
            'mysql:host=localhost;dbname=gestor_suscripciones;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        // Verificar salud de la base de datos
        $dbHealthStmt = $pdo->prepare('SELECT COUNT(*) as table_count FROM information_schema.tables WHERE table_schema = ?');
        $dbHealthStmt->execute(['gestor_suscripciones']);
        $dbHealth = $dbHealthStmt->fetch(PDO::FETCH_ASSOC);

        // Estadísticas del sistema
        $systemStatsStmt = $pdo->prepare('
            SELECT
                (SELECT COUNT(*) FROM users) as total_users,
                (SELECT COUNT(*) FROM clientes WHERE owner_id = ?) as my_clients,
                (SELECT COUNT(*) FROM cliente_suscripciones WHERE owner_id = ?) as my_subscriptions,
                (SELECT COUNT(*) FROM pagos WHERE owner_id = ?) as my_payments,
                (SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE) as unread_notifications
        ');
        $systemStatsStmt->execute([$userId, $userId, $userId, $userId]);
        $stats = $systemStatsStmt->fetch(PDO::FETCH_ASSOC);

        // Estado del sistema
        $systemHealth = [
            'status' => 'healthy',
            'timestamp' => date('Y-m-d H:i:s'),
            'database' => [
                'status' => 'connected',
                'tables' => (int)$dbHealth['table_count']
            ],
            'user_stats' => [
                'total_users' => (int)$stats['total_users'],
                'my_clients' => (int)$stats['my_clients'],
                'my_subscriptions' => (int)$stats['my_subscriptions'],
                'my_payments' => (int)$stats['my_payments'],
                'unread_notifications' => (int)$stats['unread_notifications']
            ],
            'server_info' => [
                'php_version' => phpversion(),
                'memory_usage' => memory_get_usage(true),
                'memory_limit' => ini_get('memory_limit')
            ]
        ];

        echo json_encode($systemHealth);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'timestamp' => date('Y-m-d H:i:s'),
            'error' => $e->getMessage()
        ]);
    }
    exit;
}

// 404 para todo lo demás
http_response_code(404);
echo json_encode(['error' => 'Endpoint no encontrado']);
