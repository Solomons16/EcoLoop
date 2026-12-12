<?php
/**
 * EcoLoop - Configuración global de la aplicación (config/configuracion.php).
 * Universidad de Investigación y Desarrollo (UDI) - Sede Barrancabermeja
 * Área de Bienestar Universitario
 */

// Zona horaria de Colombia
define('APP_TIMEZONE', 'America/Bogota');
date_default_timezone_set(APP_TIMEZONE);

// Nombre de la aplicación
define('APP_NAME', 'EcoLoop');
define('APP_SUBTITLE', 'Gestión y trazabilidad de residuos sólidos - UDI Barrancabermeja');

// Rutas base
define('BASE_PATH', dirname(__DIR__));
// Por defecto la app vive en http://localhost/EcoLoop (Apache/XAMPP).
// Se puede sobrescribir con la variable de entorno ECOLOOP_BASE_URL
// (p. ej. '' para el servidor embebido: php -S localhost:8000 index.php)
define('BASE_URL', getenv('ECOLOOP_BASE_URL') !== false ? getenv('ECOLOOP_BASE_URL') : '/EcoLoop');

// Configuración de base de datos (MySQL / MariaDB de XAMPP)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'ecoloop');
define('DB_USER', 'root');
define('DB_PASS', ''); // XAMPP por defecto viene sin contraseña para root
define('DB_CHARSET', 'utf8mb4');

// Paginación por defecto para listados
define('PAGE_SIZE', 20);

// Roles del sistema
define('ROL_ADMIN', 1);
define('ROL_COORDINADOR', 2);
define('ROL_OPERATIVO', 3);

// Estados de una recolección (nunca se elimina físicamente)
define('EST_ACTIVO', 'activo');
define('EST_CORREGIDO', 'corregido');
define('EST_ANULADO', 'anulado');

// Autoload de clases del proyecto: busca en core/, controller/, model/ y entities/
spl_autoload_register(function (string $class): void {
    foreach (['core', 'controller', 'model', 'entities'] as $carpeta) {
        $file = BASE_PATH . '/' . $carpeta . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});
