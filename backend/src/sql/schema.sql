-- Schema completo de base de datos MySQL
-- Tablas para multi-tenant con owner_id
-- Índices para performance y constraints para integridad
-- TZ del servidor: America/Guatemala (UTC-6)

-- Tabla de usuarios (dueños del negocio)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    timezone VARCHAR(50) DEFAULT 'America/Guatemala',
    currency ENUM('GTQ', 'USD') DEFAULT 'GTQ',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login_at TIMESTAMP NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Catálogo de aplicaciones disponibles (Netflix, Spotify, etc.)
CREATE TABLE apps (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    icon_url VARCHAR(500),
    pricing_model ENUM('monthly', 'annual') DEFAULT 'monthly',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Cuentas/correos que el usuario paga (sus Netflix, Spotify propios) - PAR 1
CREATE TABLE app_cuentas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    owner_id INT NOT NULL,
    app_id INT NOT NULL,
    correo VARCHAR(255) NOT NULL,
    costo_ciclo DECIMAL(10,2) NOT NULL,
    ciclo ENUM('mensual', 'anual') NOT NULL DEFAULT 'mensual',
    capacidad INT NOT NULL DEFAULT 1 CHECK (capacidad >= 1),
    proximo_pago DATE NOT NULL,
    estado ENUM('activa', 'pausada') NOT NULL DEFAULT 'activa',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (app_id) REFERENCES apps(id) ON DELETE RESTRICT,
    -- Índice único: no duplicar (owner_id, app_id, correo)
    UNIQUE KEY unique_owner_app_email (owner_id, app_id, correo)
);

-- Clientes del usuario
CREATE TABLE clientes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    owner_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255),
    phone VARCHAR(50),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Suscripciones: asignación de app a cliente usando cuenta específica
CREATE TABLE cliente_suscripciones (
    id INT PRIMARY KEY AUTO_INCREMENT,
    owner_id INT NOT NULL,
    cliente_id INT NOT NULL,
    app_cuenta_id INT NOT NULL,
    monthly_price DECIMAL(10,2) NOT NULL,
    start_date DATE NOT NULL,
    next_payment_date DATE NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
    FOREIGN KEY (app_cuenta_id) REFERENCES app_cuentas(id) ON DELETE RESTRICT,
    -- Índice único: un cliente no puede tener múltiples suscripciones a la misma cuenta
    UNIQUE KEY unique_owner_client_app_account (owner_id, cliente_id, app_cuenta_id)
);

-- Registro de pagos
CREATE TABLE pagos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    owner_id INT NOT NULL,
    cliente_suscripcion_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    months_paid INT NOT NULL DEFAULT 1,
    payment_date DATE NOT NULL,
    num_boleta VARCHAR(50) NULL,
    num_autorizacion VARCHAR(50) NULL,
    receipt_url VARCHAR(500),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (cliente_suscripcion_id) REFERENCES cliente_suscripciones(id) ON DELETE CASCADE,
    -- Índices únicos para números de boleta y autorización (nullable)
    UNIQUE KEY unique_owner_boleta (owner_id, num_boleta),
    UNIQUE KEY unique_owner_autorizacion (owner_id, num_autorizacion)
);

-- Detalle de pagos (para pagos múltiples meses)
CREATE TABLE pago_detalle (
    id INT PRIMARY KEY AUTO_INCREMENT,
    pago_id INT NOT NULL,
    period_start DATE NOT NULL,
    period_end DATE NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (pago_id) REFERENCES pagos(id) ON DELETE CASCADE
);

-- Índices para performance
CREATE INDEX idx_app_cuentas_owner ON app_cuentas(owner_id);
CREATE INDEX idx_app_cuentas_estado ON app_cuentas(owner_id, estado);
CREATE INDEX idx_clientes_owner ON clientes(owner_id);
CREATE INDEX idx_clientes_active ON clientes(owner_id, is_active);
CREATE INDEX idx_cliente_suscripciones_owner ON cliente_suscripciones(owner_id);
CREATE INDEX idx_suscripciones_next_payment ON cliente_suscripciones(next_payment_date);
CREATE INDEX idx_suscripciones_active ON cliente_suscripciones(owner_id, is_active);
CREATE INDEX idx_pagos_owner ON pagos(owner_id);
CREATE INDEX idx_pagos_date ON pagos(payment_date);
CREATE INDEX idx_pagos_cliente_suscripcion ON pagos(cliente_suscripcion_id);

-- Tabla para registrar ejecuciones del job diario
CREATE TABLE cron_runs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    run_date DATE NOT NULL,
    started_at DATETIME NOT NULL,
    finished_at DATETIME DEFAULT NULL,
    result_json TEXT,
    owner_scope ENUM('all','single') NOT NULL DEFAULT 'all',
    UNIQUE KEY unique_run (run_date, owner_scope),
    INDEX idx_run_date (run_date),
    INDEX idx_run_scope (owner_scope)
);

-- Tabla para alertas generadas por el sistema
CREATE TABLE alerts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    owner_id INT NOT NULL,
    type ENUM('LOSS','CAPACITY','DUE') NOT NULL,
    ref_id INT DEFAULT NULL COMMENT 'ID de referencia (app_cuenta_id, cliente_suscripcion_id, etc)',
    message TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_owner_type_date (owner_id, type, created_at),
    KEY idx_owner_date (owner_id, created_at),
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
);
