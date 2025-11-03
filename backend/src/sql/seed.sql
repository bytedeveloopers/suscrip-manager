-- Datos de ejemplo para desarrollo y testing
-- Usuario demo, apps populares, clientes de ejemplo

-- Usuario demo - Credenciales: email=demo@ejemplo.com, password=demo123
INSERT INTO users (email, password_hash, name, timezone, currency) VALUES
('demo@ejemplo.com', '$2y$10$xhN6Hfgcd36fR4mvad/5nOlaBXt7K8zKm7nQkw7piFr69YZ/Dk52S', 'Usuario Demo', 'America/Guatemala', 'GTQ');

-- Apps populares
INSERT INTO apps (name, description, pricing_model) VALUES
('Netflix', 'Plataforma de streaming de video', 'monthly'),
('Spotify', 'Servicio de música en streaming', 'monthly'),
('Disney+', 'Contenido Disney, Marvel, Star Wars', 'monthly'),
('Amazon Prime', 'Video streaming y beneficios Prime', 'monthly'),
('Adobe Creative Suite', 'Suite de herramientas creativas', 'monthly'),
('Microsoft 365', 'Office y servicios en la nube', 'monthly'),
('Canva Pro', 'Herramienta de diseño gráfico', 'monthly'),
('YouTube Premium', 'YouTube sin anuncios + música', 'monthly');

-- Cuentas demo del usuario (las que él paga)
INSERT INTO app_cuentas (owner_id, app_id, correo, costo_ciclo, ciclo, capacidad, proximo_pago, estado) VALUES
(1, 1, 'familia.perez@gmail.com', 99.00, 'mensual', 4, '2025-11-15', 'activa'),
(1, 2, 'musica.familia@gmail.com', 39.00, 'mensual', 6, '2025-11-10', 'activa'),
(1, 3, 'disney.casa@gmail.com', 79.00, 'mensual', 4, '2025-11-20', 'activa');

-- Clientes demo del usuario
INSERT INTO clientes (owner_id, name, email, phone, is_active) VALUES
(1, 'Juan Pérez', 'juan.perez@email.com', '5551234567', TRUE),
(1, 'María García', 'maria.garcia@email.com', '5559876543', TRUE),
(1, 'Carlos López', 'carlos.lopez@email.com', '5555555555', TRUE),
(1, 'Ana Rodríguez', 'ana.rodriguez@email.com', '5554444444', FALSE);

-- Suscripciones demo activas
INSERT INTO cliente_suscripciones (owner_id, cliente_id, app_cuenta_id, monthly_price, start_date, next_payment_date, is_active) VALUES
(1, 1, 1, 25.00, '2025-10-01', '2025-11-01', TRUE),  -- Juan -> Netflix
(1, 1, 2, 10.00, '2025-10-01', '2025-11-01', TRUE),  -- Juan -> Spotify
(1, 2, 1, 25.00, '2025-10-15', '2025-11-15', TRUE),  -- María -> Netflix
(1, 3, 3, 20.00, '2025-10-20', '2025-11-20', TRUE);  -- Carlos -> Disney+

-- Algunos pagos de ejemplo
INSERT INTO pagos (owner_id, cliente_suscripcion_id, amount, months_paid, payment_date, num_boleta, num_autorizacion, notes) VALUES
(1, 1, 75.00, 3, '2025-10-28', 'BOL-2025-001', 'AUTH-12345', 'Pago Netflix 3 meses Juan'),
(1, 2, 30.00, 3, '2025-10-28', 'BOL-2025-002', 'AUTH-12346', 'Pago Spotify 3 meses Juan'),
(1, 3, 50.00, 2, '2025-10-27', 'BOL-2025-003', 'AUTH-12347', 'Pago Netflix 2 meses María');

-- Detalle de pagos múltiples meses
INSERT INTO pago_detalle (pago_id, period_start, period_end, amount) VALUES
(1, '2025-11-01', '2025-11-30', 25.00),
(1, '2025-12-01', '2025-12-31', 25.00),
(1, '2026-01-01', '2026-01-31', 25.00),
(2, '2025-11-01', '2025-11-30', 10.00),
(2, '2025-12-01', '2025-12-31', 10.00),
(2, '2026-01-01', '2026-01-31', 10.00),
(3, '2025-11-15', '2025-12-14', 25.00),
(3, '2025-12-15', '2026-01-14', 25.00);

-- NOTA: En producción, eliminar estos datos demo
