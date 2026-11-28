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
}