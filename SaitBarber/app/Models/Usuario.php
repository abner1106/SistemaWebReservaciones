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

    public static function buscarPorId(int $usuarioId): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM usuarios WHERE id = ? AND activo = 1');
        $stmt->execute([$usuarioId]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function usernameEnUsoPorOtro(int $usuarioId, string $username): bool
    {
        $stmt = Database::pdo()->prepare('SELECT id FROM usuarios WHERE username = ? AND id <> ? LIMIT 1');
        $stmt->execute([$username, $usuarioId]);
        return $stmt->fetchColumn() !== false;
    }

    public static function obtenerBarberos(): array
    {
        $sql = "SELECT u.*, b.id AS barbero_id, b.especialidad, b.activo AS barbero_activo
                FROM usuarios u
                JOIN barberos b ON b.usuario_id = u.id
                WHERE u.rol = 'barbero'
                ORDER BY u.nombre_completo";
        $stmt = Database::pdo()->query($sql);
        return $stmt->fetchAll();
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

    public static function actualizarCredenciales(int $usuarioId, string $username, ?string $password): bool
    {
        $pdo = Database::pdo();

        if ($password === null) {
            $stmt = $pdo->prepare('UPDATE usuarios SET username = ? WHERE id = ? AND activo = 1');
            $stmt->execute([$username, $usuarioId]);
        } else {
            $passwordHash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare(
                'UPDATE usuarios
                 SET username = ?, password_hash = ?, debe_cambiar_password = 0
                 WHERE id = ? AND activo = 1'
            );
            $stmt->execute([$username, $passwordHash, $usuarioId]);
        }

        return $stmt->rowCount() > 0;
    }
}