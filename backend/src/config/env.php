<?php
// TODO: Cargador de variables de entorno
// - Cargar archivo .env usando vlucas/phpdotenv
// - Validar variables requeridas
// - Configurar timezone por defecto

use Dotenv\Dotenv;

// TODO: Cargar variables de entorno
$dotenv = Dotenv::createImmutable(__DIR__ . '/../../');
$dotenv->load();

// TODO: Validar variables requeridas
// $dotenv->required(['DB_HOST', 'DB_NAME', 'DB_USER']); // Comentado temporalmente

// TODO: Configurar zona horaria
$timezone = $_ENV['TIMEZONE'] ?? 'America/Guatemala';
date_default_timezone_set($timezone);

// TODO: Configurar nivel de errores según entorno
if (($_ENV['APP_ENV'] ?? 'production') === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}
