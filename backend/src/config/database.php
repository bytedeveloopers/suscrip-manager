<?php
// TODO: Configuración de conexión PDO a MySQL
// - Leer credenciales desde variables de entorno
// - Configurar opciones PDO para seguridad
// - Manejo de errores de conexión
// - Singleton para reutilizar conexión



if (!function_exists('getDbConnection')) {
    function getDbConnection()
    {
        static $pdo = null;

        if ($pdo === null) {
            $host = $_ENV['DB_HOST'] ?? 'localhost';
            $dbname = $_ENV['DB_NAME'] ?? 'gestor_suscripciones';
            $username = $_ENV['DB_USER'] ?? 'root';
            $password = $_ENV['DB_PASS'] ?? '';

            $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";

            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];

            try {
                $pdo = new PDO($dsn, $username, $password, $options);
            } catch (PDOException $e) {
                throw new PDOException("Error de conexión a la base de datos: " . $e->getMessage());
            }
        }

        return $pdo;
    }
}
