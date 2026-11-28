<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Comentario
{
    public static function crear(
        int $clienteId,
        int $autorUsuarioId,
        int $barberoId,
        string $texto,
        ?int $calificacion
    ): bool {
        $sql = "INSERT INTO comentarios (barbero_id, cliente_id, autor_usuario_id, texto, calificacion)
                SELECT b.id, ?, ?, ?, ?
                FROM barberos b
                JOIN usuarios u ON u.id = b.usuario_id
                WHERE b.id = ? AND b.activo = 1 AND u.activo = 1";
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$clienteId, $autorUsuarioId, $texto, $calificacion, $barberoId]);

        return $stmt->rowCount() === 1;
    }

    public static function obtenerPorBarbero(int $barberoId): array
    {
        $sql = "SELECT c.id, c.texto, c.calificacion, c.creado_en,
                       u.nombre_completo AS cliente_nombre
                FROM comentarios c
                JOIN usuarios u ON u.id = c.autor_usuario_id
                WHERE c.barbero_id = ?
                ORDER BY c.creado_en DESC, c.id DESC";
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$barberoId]);

        return $stmt->fetchAll();
    }

    public static function obtenerPorCliente(int $clienteId): array
    {
        $sql = "SELECT c.id, c.texto, c.calificacion, c.creado_en,
                       u.nombre_completo AS barbero_nombre
                FROM comentarios c
                JOIN barberos b ON b.id = c.barbero_id
                JOIN usuarios u ON u.id = b.usuario_id
                WHERE c.cliente_id = ?
                ORDER BY c.creado_en DESC, c.id DESC";
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$clienteId]);

        return $stmt->fetchAll();
    }
}