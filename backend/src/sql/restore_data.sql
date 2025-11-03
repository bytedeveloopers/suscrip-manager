-- Restaurar datos con la nueva estructura

-- Restaurar usuarios
INSERT INTO users SELECT * FROM users_backup;

-- Restaurar apps
INSERT INTO apps SELECT * FROM apps_backup;

-- Restaurar app_accounts -> app_cuentas
INSERT INTO app_cuentas (id, owner_id, app_id, correo, costo_ciclo, ciclo, capacidad, proximo_pago, estado, created_at, updated_at)
SELECT id, owner_id, app_id, correo, costo_ciclo, ciclo, capacidad, proximo_pago, estado, created_at, updated_at
FROM app_accounts_backup;

-- Restaurar clients -> clientes
INSERT INTO clientes (id, owner_id, name, email, phone, is_active, created_at)
SELECT id, owner_id, name, email, phone, is_active, created_at
FROM clients_backup;

-- Restaurar client_subscriptions -> cliente_suscripciones
INSERT INTO cliente_suscripciones (id, owner_id, cliente_id, app_cuenta_id, monthly_price, start_date, next_payment_date, is_active, created_at)
SELECT id, owner_id, client_id, app_account_id, monthly_price, start_date, next_payment_date, is_active, created_at
FROM client_subscriptions_backup;

-- Restaurar payments -> pagos (ajustando campos)
INSERT INTO pagos (id, owner_id, cliente_suscripcion_id, amount, months_paid, payment_date, num_autorizacion, receipt_url, notes, created_at)
SELECT id, owner_id, client_subscription_id, amount, months_paid, payment_date, authorization_code, receipt_url, notes, created_at
FROM payments_backup;

-- Restaurar payment_details -> pago_detalle
INSERT INTO pago_detalle (id, pago_id, period_start, period_end, amount)
SELECT id, payment_id, period_start, period_end, amount
FROM payment_details_backup;

-- Limpiar tablas temporales
DROP TEMPORARY TABLE users_backup;
DROP TEMPORARY TABLE apps_backup;
DROP TEMPORARY TABLE app_accounts_backup;
DROP TEMPORARY TABLE clients_backup;
DROP TEMPORARY TABLE client_subscriptions_backup;
DROP TEMPORARY TABLE payments_backup;
DROP TEMPORARY TABLE payment_details_backup;
