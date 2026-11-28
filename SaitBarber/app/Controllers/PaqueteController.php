<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Models\Paquete;

final class PaqueteController extends Controller
{
    public function index(): void
    {
        if (!Auth::check() || Auth::rol() !== 'barbero' || empty($_SESSION['barbero_id'])) {
            $this->redirect('/dashboard');
        }

        $this->render('paquetes.index', [
            'titulo' => 'Paquetes',
            'paquetes' => Paquete::obtenerCompartidos(),
        ]);
    }

    public function crear(): void
    {
        if (!Auth::check() || Auth::rol() !== 'barbero' || empty($_SESSION['barbero_id'])) {
            $this->redirect('/dashboard');
        }

        $csrfToken = $_POST['csrf_token'] ?? null;
        Csrf::verificar(\is_string($csrfToken) ? $csrfToken : null);

        $nombre = $_POST['nombre'] ?? null;
        $descripcion = $_POST['descripcion'] ?? '';
        $precio = $_POST['precio'] ?? null;
        $duracion = $_POST['duracion_min'] ?? null;
        if (!\is_string($nombre) || !\is_string($descripcion)
            || !\is_string($precio) || !\is_string($duracion)
        ) {
            $_SESSION['flash_error'] = 'Completa correctamente los datos del paquete.';
            $this->redirect('/paquetes');
        }

        $nombre = trim($nombre);
        $descripcion = trim($descripcion);
        $longitudNombre = \function_exists('mb_strlen')
            ? \mb_strlen($nombre, 'UTF-8')
            : \strlen($nombre);
        $longitudDescripcion = \function_exists('mb_strlen')
            ? \mb_strlen($descripcion, 'UTF-8')
            : \strlen($descripcion);
        if ($nombre === '' || $longitudNombre > 100 || $longitudDescripcion > 1500) {
            $_SESSION['flash_error'] = 'El nombre es obligatorio (máximo 100 caracteres) y la descripción admite hasta 1500.';
            $this->redirect('/paquetes');
        }

        if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $precio) || (float) $precio <= 0) {
            $_SESSION['flash_error'] = 'Escribe un precio mayor que cero con máximo dos decimales.';
            $this->redirect('/paquetes');
        }

        $duracionValida = filter_var($duracion, FILTER_VALIDATE_INT);
        if ($duracionValida === false || $duracionValida < 1 || $duracionValida > 600) {
            $_SESSION['flash_error'] = 'La duración debe estar entre 1 y 600 minutos.';
            $this->redirect('/paquetes');
        }

        Paquete::crear($nombre, $descripcion, (float) $precio, $duracionValida);
        $_SESSION['flash_success'] = 'Paquete creado y compartido con ambos barberos.';
        $this->redirect('/paquetes');
    }
}