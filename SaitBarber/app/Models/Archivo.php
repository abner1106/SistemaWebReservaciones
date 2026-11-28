<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Archivo
{
    public static function crear(
        int $usuarioId,
        string $nombreOriginal,
        string $nombreAlmacenado,
        string $tipoMime,
        int $tamano
    ): int {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO archivos (usuario_id, nombre_original, nombre_almacenado, tipo_mime, tamano_bytes)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$usuarioId, $nombreOriginal, $nombreAlmacenado, $tipoMime, $tamano]);

        return (int) Database::pdo()->lastInsertId();
    }

    public static function listar(int $usuarioId, bool $todos = false): array
    {
        $sql = "SELECT a.id, a.usuario_id, a.nombre_original, a.tipo_mime, a.tamano_bytes, a.creado_en,
                       u.nombre_completo AS propietario
                FROM archivos a
                JOIN usuarios u ON u.id = a.usuario_id";
        if (!$todos) {
            $sql .= ' WHERE a.usuario_id = ?';
        }
        $sql .= ' ORDER BY a.creado_en DESC, a.id DESC';

        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($todos ? [] : [$usuarioId]);

        return $stmt->fetchAll();
    }

    public static function buscarPorId(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT id, usuario_id, nombre_original, nombre_almacenado, tipo_mime, tamano_bytes
             FROM archivos
             WHERE id = ?'
        );
        $stmt->execute([$id]);
        $archivo = $stmt->fetch();

        return $archivo === false ? null : $archivo;
    }
}