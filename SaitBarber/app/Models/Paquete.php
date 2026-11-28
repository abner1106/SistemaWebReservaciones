<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Paquete
{
    public static function obtenerCompartidos(): array
    {
        $sql = "SELECT id, nombre, descripcion, precio, duracion_min
                FROM paquetes
                WHERE activo = 1
                ORDER BY nombre";
        return Database::pdo()->query($sql)->fetchAll();
    }

    public static function obtenerActivos(): array
    {
        return self::obtenerCompartidos();
    }

    public static function crear(string $nombre, string $descripcion, float $precio, int $duracion): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO paquetes (nombre, descripcion, precio, duracion_min, activo)
             VALUES (?, ?, ?, ?, 1)'
        );
        $stmt->execute([$nombre, $descripcion, $precio, $duracion]);
        return (int) Database::pdo()->lastInsertId();
    }
}