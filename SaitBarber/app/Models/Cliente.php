<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Cliente
{
    public static function buscarPorUsuarioId(int $usuarioId): ?array
    {
        $stmt = Database::pdo()->prepare("SELECT * FROM clientes WHERE usuario_id = ?");
        $stmt->execute([$usuarioId]);
        return $stmt->fetch() ?: null;
    }

    public static function crear(array $datos): int
    {
        $stmt = Database::pdo()->prepare("INSERT INTO clientes (usuario_id, nombre, telefono) VALUES (?, ?, ?)");
        $stmt->execute([$datos['usuario_id'], $datos['nombre'], $datos['telefono']]);
        return (int) Database::pdo()->lastInsertId();
    }
}