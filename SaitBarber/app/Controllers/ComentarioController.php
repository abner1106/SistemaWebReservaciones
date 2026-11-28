<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Models\Barbero;
use App\Models\Comentario;

final class ComentarioController extends Controller
{
    public function index(): void
    {
        if (!Auth::check()) {
            $this->redirect('/login');
        }

        $rol = Auth::rol();
        if ($rol === 'cliente') {
            $clienteId = (int) ($_SESSION['cliente_id'] ?? 0);
            if ($clienteId < 1) {
                $this->redirect('/dashboard');
            }

            $this->render('comentarios.index', [
                'titulo' => 'Reseñas',
                'rol' => $rol,
                'barberos' => Barbero::obtenerActivos(),
                'comentarios' => Comentario::obtenerPorCliente($clienteId)
            ]);
            return;
        }

        if ($rol === 'barbero') {
            $barberoId = (int) ($_SESSION['barbero_id'] ?? 0);
            if ($barberoId < 1) {
                $this->redirect('/dashboard');
            }

            $this->render('comentarios.index', [
                'titulo' => 'Mis reseñas',
                'rol' => $rol,
                'comentarios' => Comentario::obtenerPorBarbero($barberoId)
            ]);
            return;
        }

        $this->redirect('/dashboard');
    }

    public function guardar(): void
    {
        if (!Auth::check() || Auth::rol() !== 'cliente' || empty($_SESSION['cliente_id'])) {
            $this->redirect('/dashboard');
        }

        $csrfToken = $_POST['csrf_token'] ?? null;
        Csrf::verificar(\is_string($csrfToken) ? $csrfToken : null);

        $barberoInput = $_POST['barbero_id'] ?? null;
        $textoInput = $_POST['texto'] ?? null;
        $calificacionInput = $_POST['calificacion'] ?? '';

        if ((!\is_string($barberoInput) && !\is_int($barberoInput))
            || !\is_string($textoInput)
            || !\is_string($calificacionInput)
        ) {
            $_SESSION['flash_error'] = 'Completa correctamente los datos de la reseña.';
            $this->redirect('/comentarios');
        }

        $barberoId = filter_var((string) $barberoInput, FILTER_VALIDATE_INT);
        $texto = trim($textoInput);
        if ($barberoId === false || $barberoId < 1) {
            $_SESSION['flash_error'] = 'Selecciona un barbero válido.';
            $this->redirect('/comentarios');
        }

        $longitudTexto = \function_exists('mb_strlen')
            ? \mb_strlen($texto, 'UTF-8')
            : \strlen($texto);
        if ($texto === '' || $longitudTexto > 2000) {
            $_SESSION['flash_error'] = 'La reseña debe contener entre 1 y 2000 caracteres.';
            $this->redirect('/comentarios');
        }

        $calificacion = null;
        if ($calificacionInput !== '') {
            $valorCalificacion = filter_var($calificacionInput, FILTER_VALIDATE_INT);
            if ($valorCalificacion === false || $valorCalificacion < 1 || $valorCalificacion > 5) {
                $_SESSION['flash_error'] = 'La calificación debe estar entre 1 y 5.';
                $this->redirect('/comentarios');
            }
            $calificacion = $valorCalificacion;
        }

        try {
            $guardado = Comentario::crear(
                (int) $_SESSION['cliente_id'],
                (int) $_SESSION['user_id'],
                $barberoId,
                $texto,
                $calificacion
            );
        } catch (\PDOException $e) {
            error_log('Error al guardar una reseña: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'No se pudo guardar la reseña. Inténtalo de nuevo.';
            $this->redirect('/comentarios');
        }

        if (!$guardado) {
            $_SESSION['flash_error'] = 'El barbero ya no está disponible para recibir reseñas.';
            $this->redirect('/comentarios');
        }

        $_SESSION['flash_success'] = 'Tu reseña se guardó correctamente.';
        $this->redirect('/comentarios');
    }
}