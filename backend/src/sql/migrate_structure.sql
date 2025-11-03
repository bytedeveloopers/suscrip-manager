-- Backup de datos existentes antes de la restructuración
-- Timezone configurado como -06:00 (America/Guatemala)

-- Backup de usuarios (ya está correcto)
CREATE TEMPORARY TABLE users_backup AS SELECT * FROM users;

-- Backup de apps (ya está correcto)
CREATE TEMPORARY TABLE apps_backup AS SELECT * FROM apps;

-- Backup de app_accounts -> app_cuentas
CREATE TEMPORARY TABLE app_accounts_backup AS SELECT * FROM app_accounts;

-- Backup de clients -> clientes
CREATE TEMPORARY TABLE clients_backup AS SELECT * FROM clients;

-- Backup de client_subscriptions -> cliente_suscripciones
CREATE TEMPORARY TABLE client_subscriptions_backup AS SELECT * FROM client_subscriptions;

-- Backup de payments -> pagos
CREATE TEMPORARY TABLE payments_backup AS SELECT * FROM payments;

-- Backup de payment_details -> pago_detalle
CREATE TEMPORARY TABLE payment_details_backup AS SELECT * FROM payment_details;

-- Eliminar tablas existentes en orden correcto (FKs)
DROP TABLE IF EXISTS payment_details;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS client_subscriptions;
DROP TABLE IF EXISTS clients;
DROP TABLE IF EXISTS app_accounts;
DROP TABLE IF EXISTS apps;
DROP TABLE IF EXISTS users;
