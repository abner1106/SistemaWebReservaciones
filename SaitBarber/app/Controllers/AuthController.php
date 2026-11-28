<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Models\Usuario;
use App\Models\Barbero;
use App\Models\Cliente;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::check())
            $this->redirect('/dashboard');
        $this->render('auth.login', ['titulo' => 'Iniciar Sesión']);
    }

    public function login(): void
    {
        Csrf::verificar($_POST['csrf_token'] ?? null);

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $usuario = Usuario::buscarPorUsername($username);

        if ($usuario && password_verify($password, $usuario['password_hash'])) {
            $perfilId = null;
            if ($usuario['rol'] === 'barbero') {
                $perfil = Barbero::buscarPorUsuarioId((int) $usuario['id']);
                $perfilId = $perfil['id'] ?? null;
            } elseif ($usuario['rol'] === 'cliente') {
                $perfil = Cliente::buscarPorUsuarioId((int) $usuario['id']);
                $perfilId = $perfil['id'] ?? null;
            }

            Auth::login($usuario, $perfilId);
            $this->redirect('/dashboard');
        } else {
            $_SESSION['flash_error'] = 'Usuario o contraseña incorrectos.';
            $this->redirect('/login');
        }
    }

    public function showRegister(): void
    {
        if (Auth::check())
            $this->redirect('/dashboard');
        $this->render('auth.register', ['titulo' => 'Crear Cuenta']);
    }

    public function register(): void
    {
        Csrf::verificar($_POST['csrf_token'] ?? null);

        $nombre = trim($_POST['nombre'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($nombre) || empty($telefono) || strlen($password) < 6) {
            $_SESSION['flash_error'] = 'Todos los campos son obligatorios y la contraseña debe tener al menos 6 caracteres.';
            $this->redirect('/register');
        }

        // El teléfono será el username del cliente
        if (Usuario::buscarPorUsername($telefono)) {
            $_SESSION['flash_error'] = 'Ese número de teléfono ya está registrado.';
            $this->redirect('/register');
        }

        $usuarioId = Usuario::crear([
            'username' => $telefono,
            'password' => $password,
            'nombre_completo' => $nombre,
            'telefono' => $telefono,
            'rol' => 'cliente'
        ]);

        $clienteId = Cliente::crear([
            'usuario_id' => $usuarioId,
            'nombre' => $nombre,
            'telefono' => $telefono
        ]);

        $usuario = Usuario::buscarPorUsername($telefono);
        Auth::login($usuario, $clienteId);
        $this->redirect('/dashboard');
    }

    public function logout(): void
    {
        Auth::logout();
        $this->redirect('/');
    }
}