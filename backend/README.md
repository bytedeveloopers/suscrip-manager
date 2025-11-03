# Backend - API REST en PHP

## Tecnologías

- PHP 8.0+ con PDO
- MySQL/MariaDB
- Sesiones nativas PHP
- Composer para dependencias
- CRON jobs para tareas programadas

## Setup Local

```bash
# Instalar dependencias
composer install

# Configurar variables de entorno
cp .env.example .env
# Editar .env con credenciales locales

# Crear base de datos MySQL
mysql -u root -p
CREATE DATABASE suscrip_manager;

# Importar schema
mysql -u root -p suscrip_manager < src/sql/schema.sql

# Configurar virtual host Apache
# Document root: /backend/public/
```

## Estructura API

- `POST /api/auth/login` - Login usuario
- `POST /api/auth/logout` - Logout
- `GET /api/auth/me` - Usuario actual
- `GET /api/summary` - Resumen dashboard
- `GET /api/clients` - Lista clientes
- `POST /api/clients` - Crear cliente
- `GET /api/apps` - Apps disponibles
- `POST /api/subscriptions` - Asignar app a cliente
- `POST /api/payments` - Registrar pago

## Despliegue en Hostinger

1. Subir carpeta `backend/` como `/api` en el dominio
2. Configurar base de datos MySQL en hPanel
3. Subir `.env` con credenciales reales (NO incluir en repositorio)
4. Configurar CRON job en hPanel para `src/cron/daily.php`

## Seguridad

- Validación server-side en todos los endpoints
- Sesiones PHP con configuración segura
- Sanitización de inputs
- Filtrado por owner_id para multi-tenant

## CRON Job (Recordatorios)

Configurar en hPanel → CRON Jobs:

- Comando: `php /home/usuario/public_html/api/src/cron/daily.php`
- Frecuencia: `0 9 * * *` (9:00 AM diario)
