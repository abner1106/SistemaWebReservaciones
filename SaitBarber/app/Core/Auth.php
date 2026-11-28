<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    public static function login(array $usuario, ?int $perfilId = null): void
    {
        session_regenerate_id(true); // Evita fijación de sesión
        $_SESSION['user_id'] = $usuario['id'];
        $_SESSION['username'] = $usuario['username'];
        $_SESSION['nombre'] = $usuario['nombre_completo'];
        $_SESSION['rol'] = $usuario['rol'];
        $_SESSION['debe_cambiar_password'] = (int) $usuario['debe_cambiar_password'];

        if ($usuario['rol'] === 'barbero' && $perfilId) {
            $_SESSION['barbero_id'] = $perfilId;
        } elseif ($usuario['rol'] === 'cliente' && $perfilId) {
            $_SESSION['cliente_id'] = $perfilId;
        }
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        session_destroy();
    }

    public static function check(): bool
    {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }

        $stmt = Database::pdo()->prepare('SELECT activo FROM usuarios WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        if ((int) $stmt->fetchColumn() !== 1) {
            self::logout();
            return false;
        }

        return true;
    }

    public static function rol(): ?string
    {
        return $_SESSION['rol'] ?? null;
    }
}