<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Models\Cita;

final class CitaController extends Controller
{
    public function index(): void
    {
        if (!Auth::check() || Auth::rol() !== 'barbero' || empty($_SESSION['barbero_id'])) {
            $this->redirect('/dashboard');
        }

        $barberoId = (int) $_SESSION['barbero_id'];
        $citas = Cita::obtenerPorBarbero($barberoId);

        $this->render('citas.index', [
            'titulo' => 'Mis Citas',
            'citas' => $citas,
        ]);
    }

    public function cambiarEstado(): void
    {
        if (!Auth::check() || Auth::rol() !== 'barbero' || empty($_SESSION['barbero_id'])) {
            $this->redirect('/dashboard');
        }

        Csrf::verificar($_POST['csrf_token'] ?? null);

        $citaId = (int) ($_POST['cita_id'] ?? 0);
        $estado = $_POST['estado'] ?? '';
        $estadosPermitidos = ['confirmada', 'rechazada', 'cancelada', 'completada'];

        if (in_array($estado, $estadosPermitidos, true)) {
            Cita::actualizarEstado($citaId, $estado, (int) $_SESSION['barbero_id']);
        }

        $this->redirect('/citas');
    }

    public function showReprogramar(string $id): void
    {
        if (!Auth::check() || Auth::rol() !== 'barbero' || empty($_SESSION['barbero_id'])) {
            $this->redirect('/dashboard');
        }

        $this->render('citas.reprogramar', [
            'titulo' => 'Reprogramar Cita',
            'cita_id' => (int) $id,
        ]);
    }

    public function reprogramar(): void
    {
        if (!Auth::check() || Auth::rol() !== 'barbero' || empty($_SESSION['barbero_id'])) {
            $this->redirect('/dashboard');
        }

        Csrf::verificar($_POST['csrf_token'] ?? null);

        $citaId = (int) ($_POST['cita_id'] ?? 0);
        $fecha = $_POST['fecha'] ?? '';
        $inicio = $_POST['hora_inicio'] ?? '';
        $fin = $_POST['hora_fin'] ?? '';

        if (Cita::reprogramar($citaId, (int) $_SESSION['barbero_id'], $fecha, $inicio, $fin)) {
            $_SESSION['flash_success'] = 'Cita reprogramada correctamente.';
            $this->redirect('/citas');
        }

        $this->redirect('/citas/reprogramar/' . $citaId);
    }
}
