<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Models\Usuario;

final class CuentaController extends Controller
{
    public function index(): void
    {
        if (!Auth::check()) {
            $this->redirect('/login');
        }

        $usuario = Usuario::buscarPorId((int) $_SESSION['user_id']);
        if ($usuario === null) {
            Auth::logout();
            $this->redirect('/login');
        }

        $this->render('cuenta.index', [
            'titulo' => 'Mi cuenta',
            'usuario' => $usuario
        ]);
    }

    public function actualizar(): void
    {
        if (!Auth::check()) {
            $this->redirect('/login');
        }

        Csrf::verificar($_POST['csrf_token'] ?? null);

        $username = $_POST['username'] ?? null;
        $passwordActual = $_POST['password_actual'] ?? null;
        $passwordNueva = $_POST['password_nueva'] ?? '';
        $confirmacion = $_POST['confirmacion'] ?? '';

        if (!\is_string($username)
            || !\is_string($passwordActual)
            || !\is_string($passwordNueva)
            || !\is_string($confirmacion)
        ) {
            $_SESSION['flash_error'] = 'Completa correctamente los campos de la cuenta.';
            $this->redirect('/cuenta');
        }

        $username = trim($username);
        if (!preg_match('/\A[A-Za-z0-9._-]{3,50}\z/', $username)) {
            $_SESSION['flash_error'] = 'El usuario debe tener entre 3 y 50 caracteres: letras, números, punto, guion o guion bajo.';
            $this->redirect('/cuenta');
        }

        if ($passwordNueva !== '' && (\strlen($passwordNueva) < 8 || \strlen($passwordNueva) > 72)) {
            $_SESSION['flash_error'] = 'La contraseña nueva debe tener entre 8 y 72 bytes.';
            $this->redirect('/cuenta');
        }

        if ($passwordNueva !== $confirmacion) {
            $_SESSION['flash_error'] = 'La confirmación no coincide con la contraseña nueva.';
            $this->redirect('/cuenta');
        }

        $usuarioId = (int) $_SESSION['user_id'];
        $usuario = Usuario::buscarPorId($usuarioId);
        if ($usuario === null) {
            Auth::logout();
            $this->redirect('/login');
        }

        if (!password_verify($passwordActual, (string) $usuario['password_hash'])) {
            $_SESSION['flash_error'] = 'La contraseña actual no es correcta.';
            $this->redirect('/cuenta');
        }

        if ((int) $usuario['debe_cambiar_password'] === 1 && $passwordNueva === '') {
            $_SESSION['flash_error'] = 'Debes establecer una contraseña nueva antes de continuar.';
            $this->redirect('/cuenta');
        }

        if ($username === $usuario['username'] && $passwordNueva === '') {
            $_SESSION['flash_error'] = 'No hay cambios para guardar.';
            $this->redirect('/cuenta');
        }

        if (Usuario::usernameEnUsoPorOtro($usuarioId, $username)) {
            $_SESSION['flash_error'] = 'Ese nombre de usuario ya está en uso.';
            $this->redirect('/cuenta');
        }

        try {
            $actualizado = Usuario::actualizarCredenciales(
                $usuarioId,
                $username,
                $passwordNueva === '' ? null : $passwordNueva
            );
        } catch (\PDOException $e) {
            $errorInfo = $e->errorInfo ?? null;
            if (\is_array($errorInfo) && (int) ($errorInfo[1] ?? 0) === 1062) {
                $_SESSION['flash_error'] = 'Ese nombre de usuario ya está en uso.';
            } else {
                error_log('Error al actualizar credenciales: ' . $e->getMessage());
                $_SESSION['flash_error'] = 'No se pudieron actualizar los datos. Inténtalo de nuevo.';
            }
            $this->redirect('/cuenta');
        }

        if (!$actualizado) {
            $_SESSION['flash_error'] = 'La cuenta ya no está activa o no se pudo actualizar.';
            Auth::logout();
            $this->redirect('/login');
        }

        $_SESSION['username'] = $username;
        if ($passwordNueva !== '') {
            $_SESSION['debe_cambiar_password'] = 0;
        }
        $_SESSION['flash_success'] = 'Los datos de tu cuenta se actualizaron correctamente.';
        $this->redirect('/cuenta');
    }
}
