<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

final class Database
{
    private static ?PDO $pdo = null;

    private function __construct()
    {
    }
    private function __clone()
    {
    }

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // lanza excepciones
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,                 // consultas preparadas reales
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ];

        try {
            self::$pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // En producción nunca exponer credenciales
            if (APP_ENV === 'local') {
                die('Error de conexión a la BD: ' . $e->getMessage());
            }
            error_log('DB connection error: ' . $e->getMessage());
            http_response_code(500);
            exit('Error interno del servidor.');
        }

        return self::$pdo;
    }
}