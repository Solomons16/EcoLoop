<?php
/**
 * EcoLoop - Conexión PDO a MySQL (una única instancia compartida).
 * Todas las consultas del sistema usan sentencias preparadas.
 */

require_once __DIR__ . '/../config/configuracion.php';

final class Database
{
    private static ?PDO $pdo = null;

    private function __construct() {}

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
            );
            try {
                self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false, // prepares nativos del servidor
                ]);
            } catch (PDOException $e) {
                http_response_code(500);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'ok'    => false,
                    'error' => 'No se pudo conectar con la base de datos: ' . $e->getMessage(),
                ]);
                exit;
            }
        }
        return self::$pdo;
    }
}
