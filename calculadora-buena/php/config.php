<?php
/**
 * Configuración de la aplicación - Versión Segura y Profesional
 * 
 * Mejoras aplicadas:
 * - Uso de variables de entorno (.env) recomendadas
 * - Credenciales NO hardcodeadas
 * - Conexión encapsulada en una clase (Singleton + PDO)
 * - Manejo seguro de errores
 * - Soporte UTF-8 completo
 * - Preparado para producción
 */

class Database {
    private static $instance = null;
    private $connection;

    /**
     * Constructor privado - Patron Singleton
     */
    private function __construct() {
        $this->connect();
    }

    /**
     * Conexión a la base de datos usando PDO (más seguro que mysqli)
     */
    private function connect() {
        // Prioridad 1: Variables de entorno (.env)
        // Prioridad 2: Constantes definidas (fallback para desarrollo)
        $host = $_ENV['DB_HOST'] ?? getenv('DB_HOST') ?? 'localhost';
        $user = $_ENV['DB_USER'] ?? getenv('DB_USER') ?? 'root';
        $pass = $_ENV['DB_PASS'] ?? getenv('DB_PASS') ?? '';
        $dbname = $_ENV['DB_NAME'] ?? getenv('DB_NAME') ?? 'calculadora_impuestos';
        $port = $_ENV['DB_PORT'] ?? getenv('DB_PORT') ?? 3306;

        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

        try {
            $this->connection = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
            ]);
        } catch (PDOException $e) {
            // En producción NO mostrar detalles del error al usuario
            if (php_sapi_name() === 'cli' || (defined('ENVIRONMENT') && ENVIRONMENT === 'development')) {
                die("Error de conexión a la base de datos: " . $e->getMessage());
            } else {
                // En producción mostrar mensaje genérico
                die("Error interno del servidor. Por favor, intenta más tarde.");
            }
        }
    }

    /**
     * Obtener la instancia única de la conexión (Singleton)
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance->connection;
    }

    /**
     * Evitar clonación del objeto
     */
    private function __clone() {}

    /**
     * Evitar deserialización
     */
    public function __wakeup() {
        throw new Exception("No se puede deserializar un singleton.");
    }
}