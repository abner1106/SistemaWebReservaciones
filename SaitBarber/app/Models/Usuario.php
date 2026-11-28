<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Usuario
{
    public static function buscarPorUsername(string $username): ?array
    {
        $stmt = Database::pdo()->prepare("SELECT * FROM usuarios WHERE username = ? AND activo = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function crear(array $datos): int
    {
        $sql = "INSERT INTO usuarios (username, password_hash, nombre_completo, telefono, rol, debe_cambiar_password) 
                VALUES (:username, :password, :nombre, :telefono, :rol, :cambiar)";
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([
            ':username' => $datos['username'],
            ':password' => password_hash($datos['password'], PASSWORD_BCRYPT),
            ':nombre' => $datos['nombre_completo'],
            ':telefono' => $datos['telefono'] ?? null,
            ':rol' => $datos['rol'],
            ':cambiar' => $datos['rol'] === 'barbero' ? 1 : 0
        ]);
        return (int) Database::pdo()->lastInsertId();
    }
}