<?php
/**
 * Conexión única a la BD con PDO (patrón Singleton).
 * Equivale a tener un solo SqlConnection reutilizable.
 */
class Database
{
    private static ?PDO $conexion = null;

    public static function conectar(): PDO
    {
        if (self::$conexion === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            self::$conexion = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // lanza excepciones
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // arreglos asociativos
                PDO::ATTR_EMULATE_PREPARES   => false,                  // consultas preparadas reales
            ]);
            // Hora de México (sin horario de verano desde 2022) para NOW() y CURRENT_TIMESTAMP
            self::$conexion->exec("SET time_zone = '-06:00'");
        }
        return self::$conexion;
    }
}
