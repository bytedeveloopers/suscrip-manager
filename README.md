# 📱 Suscrip Manager# Sistema de Gestión de Suscripciones

> **Sistema integral de gestión de suscripciones y cobros**## Descripción

Un sistema web completo para gestionar clientes, suscripciones de aplicaciones, pagos y generar reportes automáticos. Incluye notificaciones por email y un dashboard intuitivo para el control total de tu negocio de suscripciones.Monorepo para sistema de gestión de suscripciones y cobros desplegado en Hostinger.

Stack: Frontend React SPA + Backend PHP + MySQL.

## ✨ Características Principales

## Arquitectura

### 🏠 **Dashboard Inteligente**

- 📊 Vista general con métricas en tiempo real- **Frontend**: React + Vite + Tailwind (SPA estático)

- 💰 Resumen de ingresos y gastos- **Backend**: PHP REST API + MySQL + Sesiones + CRON

- 📈 Gráficos de rendimiento- **Despliegue**: Hostinger (Apache + MySQL + SMTP)

- 🔔 Alertas de pagos pendientes

## Instalación Local

### 👥 **Gestión de Clientes**

- ✅ CRUD completo de clientes### Prerequisitos

- 📱 Tracking de suscripciones activas

- ⏰ Control de fechas de vencimiento- Node.js 18+ y npm

- 🚨 Identificación automática de morosos- PHP 8.0+ con extensiones: pdo_mysql, curl, mbstring

- MySQL/MariaDB

### 💳 **Control de Apps y Servicios**- Composer

- 🔧 Gestión de aplicaciones/servicios

- 💸 Control de costos mensuales### Frontend

- 📧 Configuración de cuentas de email

- 📅 Programación de pagos```bash

cd frontend

### 💰 **Sistema de Pagos**npm install

- 📝 Registro detallado de cobrosnpm run dev

- 🧾 Generación de comprobantes```

- 📊 Historial completo de transacciones

- 🎯 Seguimiento de rentabilidad### Backend

### 📧 **Notificaciones Automáticas**```bash

- 🕰️ Emails diarios programados a las 8:00 AMcd backend

- 📋 Listado de clientes por cobrarcomposer install

- 💳 Recordatorio de cuentas por pagarcp .env.example .env

- 📊 Balance financiero del día# Configurar variables de entorno

# Importar schema SQL en MySQL

### 📈 **Reportes y Analytics**# Configurar virtual host Apache

- 📊 Reportes de morosos```

- 💹 Análisis de ingresos vs gastos

- 📅 Reportes por períodos## Despliegue en Hostinger

- 📋 Exportación de datos

### Frontend

## 🛠️ Stack Tecnológico

1. Ejecutar `npm run build` en carpeta frontend

### **Frontend**2. Subir contenido de `dist/` al dominio principal

- ⚛️ **React 18** con TypeScript3. Subir `.htaccess` de `_deploy/` para rutas SPA

- 🎨 **Tailwind CSS** para estilos

- ⚡ **Vite** como bundler### Backend

- 🔄 **Zustand** para manejo de estado

- 📱 **Responsive Design**1. Subir carpeta `backend/` como subdirectorio `/api`

2. Configurar base de datos MySQL en hPanel

### **Backend**3. Subir y configurar `.env` con credenciales reales

- 🐘 **PHP 8.2+** 4. Configurar CRON job para `cron/daily.php`

- 🗄️ **MySQL/MariaDB**

- 📬 **PHPMailer** para emails### Base de Datos

- 🔐 **Autenticación JWT**

- 🌐 **API RESTful**1. Crear DB en hPanel MySQL

2. Importar `backend/sql/schema.sql`

### **DevOps & Herramientas**3. Opcionalmente importar `backend/sql/seed.sql` para datos demo

- 📦 **Composer** (PHP)

- 📦 **NPM** (Node.js)### CRON (Recordatorios Diarios)

- 🔄 **CORS** configurado

- ⏰ **Cron Jobs** para automatización- Configurar en hPanel → CRON Jobs

- 🔔 **Service Workers** para notificaciones- Comando: `php /path/to/backend/src/cron/daily.php`

- Horario: `0 9 * * *` (9:00 AM diario)

## 🚀 Instalación Rápida

## Estructura del Proyecto

### 📋 **Prerrequisitos**

- PHP 8.2+ con extensiones: `mysqli`, `curl`, `json`, `openssl````

- MySQL/MariaDB 5.7+/suscrip-manager/

- Node.js 16+ y NPM├── frontend/ # React SPA

- Composer├── backend/ # PHP REST API

- Servidor web (Apache/Nginx) o XAMPP└── docs/ # Documentación

````

### 1️⃣ **Clonar el Repositorio**

```bash## Próximos Pasos

git clone https://github.com/tu-usuario/suscrip-manager.git

cd suscrip-managerVer `docs/` para flujos de negocio y decisiones técnicas.

````

### 2️⃣ **Configurar Backend**

```bash
cd backend

# Instalar dependencias PHP
composer install

# Crear archivo de configuración
cp .env.example .env

# Editar configuración de base de datos y SMTP
nano .env
```

### 3️⃣ **Configurar Base de Datos**

```bash
# Crear base de datos
mysql -u root -p

CREATE DATABASE suscrip_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
exit;

# Ejecutar migraciones
mysql -u root -p suscrip_manager < src/sql/schema.sql
mysql -u root -p suscrip_manager < src/sql/seed.sql
```

### 4️⃣ **Configurar Frontend**

```bash
cd ../frontend

# Instalar dependencias Node.js
npm install

# Crear configuración del frontend
cp .env.example .env

# Configurar URL del backend
echo "VITE_API_URL=http://localhost:8080" > .env
```

### 5️⃣ **Iniciar Aplicación**

**Backend (Terminal 1):**

```bash
cd backend/public
php -S localhost:8080
```

**Frontend (Terminal 2):**

```bash
cd frontend
npm run dev
```

🎉 **¡Listo!** Visita `http://localhost:3000`

## ⚙️ Configuración Avanzada

### 📧 **Configurar Emails Automáticos**

1. **Configurar SMTP en `backend/src/config/smtp.php`:**

```php
<?php
return [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'username' => 'tu-email@gmail.com',
    'password' => 'tu-app-password',
    'from_email' => 'tu-email@gmail.com',
    'from_name' => 'Suscrip Manager'
];
```

2. **Configurar Cron Job (Linux/Mac):**

```bash
# Abrir crontab
crontab -e

# Agregar línea para ejecutar a las 8:00 AM diario
0 8 * * * /usr/bin/php /ruta/a/tu/proyecto/backend/src/cron/daily_email_cron.php
```

3. **Configurar Programador de Tareas (Windows):**

```batch
# Ejecutar send_daily_emails.bat
# Programar en Programador de Tareas de Windows para las 8:00 AM
```

### 🔔 **Configurar Notificaciones Push**

1. **Generar VAPID Keys:**

```bash
cd backend
php generate_vapid_keys.php
```

2. **Configurar Service Worker:**
   El Service Worker ya está configurado en `frontend/public/sw.js`

## 📁 Estructura del Proyecto

```
suscrip-manager/
├── 📁 frontend/                 # Aplicación React
│   ├── 📁 src/
│   │   ├── 📁 components/      # Componentes reutilizables
│   │   ├── 📁 pages/          # Páginas principales
│   │   ├── 📁 services/       # APIs y servicios
│   │   ├── 📁 hooks/          # Custom hooks
│   │   └── 📁 types/          # Definiciones TypeScript
│   ├── 📁 public/            # Archivos estáticos
│   └── 📄 package.json       # Dependencias frontend
├── 📁 backend/                # API PHP
│   ├── 📁 src/
│   │   ├── 📁 controllers/   # Controladores API
│   │   ├── 📁 models/        # Modelos de datos
│   │   ├── 📁 services/      # Servicios de negocio
│   │   ├── 📁 routes/        # Rutas API
│   │   ├── 📁 config/        # Configuraciones
│   │   ├── 📁 middleware/    # Middlewares
│   │   ├── 📁 cron/          # Jobs automáticos
│   │   └── 📁 sql/           # Scripts de base de datos
│   ├── 📁 public/            # Punto de entrada público
│   └── 📄 composer.json      # Dependencias backend
└── 📁 docs/                  # Documentación
```

## 🔐 Usuarios por Defecto

El sistema viene con usuarios de ejemplo:

| Email                       | Password    | Rol     |
| --------------------------- | ----------- | ------- |
| `brennergranados@gmail.com` | `123456789` | Admin   |
| `tecnocellgt502@gmail.com`  | `123456789` | Usuario |

> ⚠️ **Importante:** Cambia estas contraseñas en producción

## 🌟 Funcionalidades Destacadas

### 💡 **Dashboard Inteligente**

- Métricas en tiempo real
- Gráficos interactivos
- Alertas contextuales
- Vista móvil optimizada

### 🤖 **Automatización**

- Emails diarios automáticos
- Detección de morosos
- Cálculos de rentabilidad
- Programación de recordatorios

### 📱 **Experiencia de Usuario**

- Interfaz moderna y limpia
- Navegación intuitiva
- Feedback visual inmediato
- Diseño responsive

### 🔒 **Seguridad**

- Autenticación JWT
- Validación de datos
- Protección CORS
- Encriptación de contraseñas

## 📚 API Endpoints

### 🔐 **Autenticación**

- `POST /api/auth/login` - Iniciar sesión
- `POST /api/auth/logout` - Cerrar sesión

### 👥 **Clientes**

- `GET /api/clients` - Listar clientes
- `POST /api/clients` - Crear cliente
- `PUT /api/clients/{id}` - Actualizar cliente
- `DELETE /api/clients/{id}` - Eliminar cliente

### 💳 **Aplicaciones**

- `GET /api/accounts` - Listar apps/servicios
- `POST /api/accounts` - Crear app/servicio
- `PUT /api/accounts/{id}` - Actualizar app/servicio

### 💰 **Pagos**

- `GET /api/payments` - Listar pagos
- `POST /api/payments` - Registrar pago

### 📊 **Reportes**

- `GET /api/reports/morosos` - Reporte de morosos
- `GET /api/reports/summary` - Resumen financiero

## 🤝 Contribuir

1. Fork el proyecto
2. Crea tu rama de feature (`git checkout -b feature/AmazingFeature`)
3. Commit tus cambios (`git commit -m 'Add some AmazingFeature'`)
4. Push a la rama (`git push origin feature/AmazingFeature`)
5. Abre un Pull Request

## 📄 Licencia

Este proyecto está bajo la Licencia MIT. Ver `LICENSE` para más detalles.

## 🆘 Soporte

Si tienes problemas o preguntas:

1. 📖 Revisa la documentación
2. 🐛 Reporta bugs en Issues
3. 💬 Pregunta en Discussions
4. 📧 Contacta al desarrollador

## 🚀 Roadmap

- [ ] 📱 App móvil nativa
- [ ] 🔔 Notificaciones WhatsApp
- [ ] 📊 Dashboard analytics avanzado
- [ ] 🤖 Integración con bots
- [ ] 💳 Pasarela de pagos
- [ ] 🌍 Multi-idioma
- [ ] 🎨 Temas personalizables
- [ ] 📊 API pública

---

**Desarrollado con ❤️ para hacer más fácil la gestión de suscripciones**
