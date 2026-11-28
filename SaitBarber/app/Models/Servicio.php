<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Servicio
{
    public static function obtenerActivos(): array
    {
        $sql = "SELECT id, nombre, descripcion, precio, duracion_min
                FROM servicios
                WHERE activo = 1
                ORDER BY nombre";
        return Database::pdo()->query($sql)->fetchAll();
    }
}