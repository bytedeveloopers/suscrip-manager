# 🚀 Guía de Instalación y Deployment - Suscrip Manager

Esta guía te llevará paso a paso para instalar y configurar Suscrip Manager en diferentes entornos.

## 📋 Tabla de Contenidos

1. [Prerrequisitos](#prerrequisitos)
2. [Instalación Local](#instalación-local)
3. [Configuración de Base de Datos](#configuración-de-base-de-datos)
4. [Configuración de Email](#configuración-de-email)
5. [Deployment en Producción](#deployment-en-producción)
6. [Configuración de Cron Jobs](#configuración-de-cron-jobs)
7. [Troubleshooting](#troubleshooting)

## 📦 Prerrequisitos

### Sistemas Soportados

- ✅ Windows 10/11
- ✅ macOS 10.15+
- ✅ Ubuntu 18.04+
- ✅ CentOS 7+

### Software Requerido

#### **Backend (PHP)**

- PHP 8.2+ con extensiones:
  - `mysqli` o `pdo_mysql`
  - `curl`
  - `json`
  - `openssl`
  - `mbstring`
  - `zip`
- MySQL 5.7+ o MariaDB 10.3+
- Composer 2.0+
- Servidor web (Apache/Nginx) o XAMPP

#### **Frontend (Node.js)**

- Node.js 16+ (recomendado 18+)
- NPM 7+ o Yarn 1.22+

#### **Herramientas de Desarrollo**

- Git 2.0+
- Editor de código (VS Code recomendado)

---

## 💻 Instalación Local

### 🔧 Opción 1: XAMPP (Windows/Mac)

#### 1. Instalar XAMPP

```bash
# Descargar desde: https://www.apachefriends.org/
# Instalar y activar Apache + MySQL
```

#### 2. Clonar el Proyecto

```bash
# Navegar a htdocs de XAMPP
cd C:\xampp\htdocs  # Windows
cd /Applications/XAMPP/xamppfiles/htdocs  # Mac

# Clonar repositorio
git clone https://github.com/tu-usuario/suscrip-manager.git
cd suscrip-manager
```

#### 3. Instalar Dependencias Backend

```bash
cd backend
composer install
```

#### 4. Instalar Dependencias Frontend

```bash
cd ../frontend
npm install
```

### 🐧 Opción 2: Servidor Linux (Ubuntu/Debian)

#### 1. Instalar Dependencias del Sistema

```bash
# Actualizar sistema
sudo apt update && sudo apt upgrade -y

# Instalar PHP y extensiones
sudo apt install php8.2 php8.2-cli php8.2-common php8.2-mysql \
php8.2-zip php8.2-curl php8.2-mbstring php8.2-xml -y

# Instalar MySQL
sudo apt install mysql-server -y

# Instalar Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Instalar Node.js (usando NodeSource)
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt-get install -y nodejs
```

#### 2. Configurar Servidor Web

```bash
# Instalar Apache
sudo apt install apache2 -y

# Habilitar mod_rewrite
sudo a2enmod rewrite

# Configurar VirtualHost (opcional)
sudo nano /etc/apache2/sites-available/suscrip-manager.conf
```

**Contenido del VirtualHost:**

```apache
<VirtualHost *:80>
    ServerName suscrip-manager.local
    DocumentRoot /var/www/suscrip-manager/backend/public

    <Directory /var/www/suscrip-manager/backend/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/suscrip-manager_error.log
    CustomLog ${APACHE_LOG_DIR}/suscrip-manager_access.log combined
</VirtualHost>
```

```bash
# Habilitar sitio
sudo a2ensite suscrip-manager.conf
sudo systemctl reload apache2
```

---

## 🗄️ Configuración de Base de Datos

### 1. Crear Base de Datos

#### **Método 1: Línea de Comandos**

```bash
# Conectar a MySQL
mysql -u root -p

# Crear base de datos
CREATE DATABASE suscrip_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# Crear usuario (recomendado para producción)
CREATE USER 'suscrip_user'@'localhost' IDENTIFIED BY 'password_seguro';
GRANT ALL PRIVILEGES ON suscrip_manager.* TO 'suscrip_user'@'localhost';
FLUSH PRIVILEGES;

exit;
```

#### **Método 2: phpMyAdmin**

1. Abrir phpMyAdmin (http://localhost/phpmyadmin)
2. Crear nueva base de datos: `suscrip_manager`
3. Seleccionar collation: `utf8mb4_unicode_ci`

### 2. Importar Esquema y Datos

```bash
cd backend

# Importar estructura de tablas
mysql -u root -p suscrip_manager < src/sql/schema.sql

# Importar datos de ejemplo (opcional)
mysql -u root -p suscrip_manager < src/sql/seed.sql
```

### 3. Configurar Conexión

```bash
# Copiar archivo de configuración
cp .env.example .env

# Editar configuración
nano .env
```

**Configuración básica `.env`:**

```env
DB_HOST=localhost
DB_NAME=suscrip_manager
DB_USER=root
DB_PASSWORD=tu_password

SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USERNAME=tu-email@gmail.com
SMTP_PASSWORD=tu-app-password
```

---

## 📧 Configuración de Email

### 1. Configurar Gmail

#### **Habilitar App Passwords en Gmail:**

1. Ir a [Google Account Settings](https://myaccount.google.com/)
2. Seguridad → Verificación en 2 pasos (debe estar habilitada)
3. Contraseñas de aplicaciones → Generar nueva
4. Copiar la contraseña generada

#### **Configurar SMTP:**

```php
// backend/src/config/smtp.php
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

### 2. Probar Configuración

```bash
# Ejecutar test de email
cd backend/public
php simple_daily_email.php
```

---

## 🌐 Deployment en Producción

### 🏗️ Preparación para Producción

#### 1. Build del Frontend

```bash
cd frontend

# Configurar variables de producción
cp .env.example .env
nano .env  # Configurar VITE_API_URL con URL de producción

# Construir aplicación
npm run build
```

#### 2. Optimizar Backend

```bash
cd backend

# Instalar solo dependencias de producción
composer install --no-dev --optimize-autoloader

# Configurar environment
cp .env.example .env
nano .env  # Configurar para producción
```

### 🚢 Deployment en Hosting Compartido

#### **1. Subir Archivos**

```bash
# Estructura de archivos en el servidor:
public_html/
├── index.html (frontend build)
├── assets/ (CSS/JS del frontend)
├── api/ (backend completo)
│   ├── src/
│   ├── vendor/
│   ├── public/
│   └── .env
```

#### **2. Configurar .htaccess**

**Frontend (.htaccess en public_html):**

```apache
RewriteEngine On
RewriteBase /

# Handle Angular and Vue.js routes
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.html [L]

# Security headers
Header always set X-Content-Type-Options nosniff
Header always set X-Frame-Options DENY
Header always set X-XSS-Protection "1; mode=block"
```

**Backend (.htaccess en public_html/api):**

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ public/index.php [QSA,L]

# Security
Options -Indexes
<Files ".env">
    Order Allow,Deny
    Deny from all
</Files>
```

### 🐳 Deployment con Docker

#### **1. Crear Dockerfile**

**Backend Dockerfile:**

```dockerfile
FROM php:8.2-apache

# Instalar extensiones PHP
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Habilitar Apache mod_rewrite
RUN a2enmod rewrite

# Copiar código
COPY . /var/www/html/

# Configurar permisos
RUN chown -R www-data:www-data /var/www/html/
```

**Frontend Dockerfile:**

```dockerfile
FROM node:18-alpine AS build
WORKDIR /app
COPY package*.json ./
RUN npm install
COPY . .
RUN npm run build

FROM nginx:alpine
COPY --from=build /app/dist /usr/share/nginx/html
COPY nginx.conf /etc/nginx/nginx.conf
```

#### **2. Docker Compose**

```yaml
version: "3.8"
services:
  backend:
    build: ./backend
    ports:
      - "8080:80"
    environment:
      - DB_HOST=db
    depends_on:
      - db

  frontend:
    build: ./frontend
    ports:
      - "3000:80"

  db:
    image: mysql:8.0
    environment:
      MYSQL_DATABASE: suscrip_manager
      MYSQL_ROOT_PASSWORD: password
    volumes:
      - mysql_data:/var/lib/mysql

volumes:
  mysql_data:
```

```bash
# Ejecutar con Docker Compose
docker-compose up -d
```

---

## ⏰ Configuración de Cron Jobs

### 🐧 Linux/Mac

#### **1. Configurar Crontab**

```bash
# Abrir editor de crontab
crontab -e

# Agregar job para emails diarios (8:00 AM)
0 8 * * * /usr/bin/php /ruta/a/tu/proyecto/backend/src/cron/daily_email_cron.php

# Alternativa con logs
0 8 * * * /usr/bin/php /ruta/a/tu/proyecto/backend/src/cron/daily_email_cron.php >> /var/log/suscrip-manager.log 2>&1
```

#### **2. Verificar Configuración**

```bash
# Listar cron jobs activos
crontab -l

# Ver logs de cron
tail -f /var/log/cron
```

### 🪟 Windows

#### **1. Usar Programador de Tareas**

1. Abrir "Programador de tareas"
2. Crear tarea básica
3. Nombre: "Suscrip Manager - Email Diario"
4. Desencadenador: Diariamente a las 8:00 AM
5. Acción: Ejecutar `send_daily_emails.bat`

#### **2. Crear Script Batch**

```batch
@echo off
cd /d "C:\xampp\htdocs\suscrip-manager\backend\src\cron"
php daily_email_cron.php
```

### ☁️ Hosting Compartido (cPanel)

#### **1. Configurar Cron Job en cPanel**

1. Ir a cPanel → Cron Jobs
2. Comando: `/usr/local/bin/php /home/usuario/public_html/api/src/cron/daily_email_cron.php`
3. Horario: `0 8 * * *`

---

## 🔧 Troubleshooting

### 🚨 Problemas Comunes

#### **Error: "Class not found"**

```bash
# Regenerar autoload de Composer
cd backend
composer dump-autoload
```

#### **Error: "Database connection failed"**

```bash
# Verificar configuración en .env
# Verificar que MySQL esté ejecutándose
sudo systemctl status mysql  # Linux
```

#### **Error: "Email not sending"**

```bash
# Verificar configuración SMTP
# Probar conexión manualmente
telnet smtp.gmail.com 587
```

#### **Error: "Frontend no conecta con Backend"**

```bash
# Verificar CORS en backend
# Verificar VITE_API_URL en frontend
# Verificar que ambos servidores estén ejecutándose
```

### 📊 Logs y Debug

#### **Habilitar Debug Mode**

```env
# En .env del backend
APP_DEBUG=true
DISPLAY_ERRORS=true

# En .env del frontend
VITE_DEBUG_MODE=true
```

#### **Ubicación de Logs**

- Backend: `backend/logs/`
- PHP errors: `error_log` (check php.ini)
- Apache: `/var/log/apache2/`
- Cron: `/var/log/cron`

### 🔍 Comandos de Verificación

```bash
# Verificar PHP y extensiones
php -v
php -m | grep mysql

# Verificar Composer
composer --version

# Verificar Node.js
node --version
npm --version

# Test de conectividad de base de datos
mysql -u usuario -p -h localhost -e "SHOW DATABASES;"

# Test de servidor web
curl -I http://localhost:8080/api/auth/login
```

---

## ✅ Lista de Verificación Post-Instalación

- [ ] ✅ Base de datos creada e importada
- [ ] ✅ Configuración `.env` completada
- [ ] ✅ Dependencias instaladas (Composer + NPM)
- [ ] ✅ Servidores ejecutándose (Frontend + Backend)
- [ ] ✅ Login funciona correctamente
- [ ] ✅ Emails de prueba enviándose
- [ ] ✅ Cron job configurado y funcionando
- [ ] ✅ CORS configurado para frontend
- [ ] ✅ Permisos de archivos correctos
- [ ] ✅ SSL configurado (producción)

---

## 🆘 Soporte Adicional

### 📧 Contacto

- **Email:** soporte@suscrip-manager.com
- **GitHub Issues:** [Reportar un problema](https://github.com/tu-usuario/suscrip-manager/issues)
- **Documentación:** [Wiki del proyecto](https://github.com/tu-usuario/suscrip-manager/wiki)

### 🌐 Recursos Útiles

- [Documentación de PHP](https://www.php.net/docs.php)
- [Documentación de React](https://react.dev/)
- [Guía de MySQL](https://dev.mysql.com/doc/)
- [Configuración de SMTP Gmail](https://support.google.com/accounts/answer/185833)

---

**¡Felicitaciones! 🎉 Tu instalación de Suscrip Manager está completa.**
