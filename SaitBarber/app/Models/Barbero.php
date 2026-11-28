<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Barbero
{
    public static function buscarPorUsuarioId(int $usuarioId): ?array
    {
        $stmt = Database::pdo()->prepare("SELECT * FROM barberos WHERE usuario_id = ?");
        $stmt->execute([$usuarioId]);
        return $stmt->fetch() ?: null;
    }

    public static function obtenerActivos(): array
    {
        $sql = "SELECT b.id, b.especialidad, u.nombre_completo
                FROM barberos b
                JOIN usuarios u ON u.id = b.usuario_id
                WHERE b.activo = 1 AND u.activo = 1
                ORDER BY u.nombre_completo";
        return Database::pdo()->query($sql)->fetchAll();
    }
}