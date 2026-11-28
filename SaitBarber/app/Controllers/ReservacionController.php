<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Models\Barbero;
use App\Models\Cita;
use App\Models\HorarioBarbero;
use App\Models\Paquete;
use App\Models\Servicio;

final class ReservacionController extends Controller
{
    public function agendar(): void
    {
        if (!Auth::check() || Auth::rol() !== 'cliente' || empty($_SESSION['cliente_id'])) {
            $this->redirect('/dashboard');
        }

        $this->render('clientes.agendar', [
            'titulo' => 'Agendar Cita',
            'barberos' => Barbero::obtenerActivos(),
            'servicios' => Servicio::obtenerActivos(),
            'paquetes' => Paquete::obtenerActivos(),
        ]);
    }

    public function disponibilidad(): void
    {
        if (!Auth::check() || Auth::rol() !== 'cliente' || empty($_SESSION['cliente_id'])) {
            $this->json(['error' => 'Inicia sesión como cliente para consultar horarios.'], 403);
        }

        $barberoId = filter_var($_GET['barbero_id'] ?? '', FILTER_VALIDATE_INT);
        $opcion = $_GET['opcion'] ?? null;
        $mes = $_GET['mes'] ?? '';
        if ($barberoId === false || $barberoId < 1 || !\is_string($opcion)
            || !\is_string($mes) || !preg_match('/^\d{4}-\d{2}$/', $mes)
        ) {
            $this->json(['error' => 'Selecciona un barbero, servicio o paquete y mes válidos.'], 422);
        }

        $mesInicio = \DateTimeImmutable::createFromFormat('!Y-m', $mes);
        $erroresMes = \DateTimeImmutable::getLastErrors();
        if (!$mesInicio || ($erroresMes !== false && ($erroresMes['warning'] || $erroresMes['error']))
            || $mesInicio->format('Y-m') !== $mes
        ) {
            $this->json(['error' => 'El mes seleccionado no es válido.'], 422);
        }

        $barberoDisponible = false;
        foreach (Barbero::obtenerActivos() as $barbero) {
            if ((int) $barbero['id'] === (int) $barberoId) {
                $barberoDisponible = true;
                break;
            }
        }
        $opcionReservable = $this->buscarOpcionReservable($opcion);
        if (!$barberoDisponible || $opcionReservable === null) {
            $this->json(['error' => 'El barbero, servicio o paquete ya no está disponible.'], 422);
        }

        $mesFin = $mesInicio->modify('last day of this month');
        $dias = HorarioBarbero::disponibilidadMes(
            (int) $barberoId,
            $mesInicio->format('Y-m-d'),
            $mesFin->format('Y-m-d'),
            (int) $opcionReservable['duracion_min']
        );
        $this->json(['dias' => $dias]);
    }

    public function verificarDisponibilidad(): void
    {
        if (!Auth::check() || Auth::rol() !== 'cliente' || empty($_SESSION['cliente_id'])) {
            $this->json(['error' => 'Inicia sesión como cliente para verificar horarios.'], 403);
        }

        Csrf::verificar($_POST['csrf_token'] ?? null);
        $barberoId = filter_var($_POST['barbero_id'] ?? '', FILTER_VALIDATE_INT);
        $opcion = $_POST['opcion'] ?? null;
        $fecha = $_POST['fecha'] ?? null;
        $horaInicio = $_POST['hora_inicio'] ?? null;
        if ($barberoId === false || $barberoId < 1
            || !\is_string($opcion) || !\is_string($fecha) || !\is_string($horaInicio)
        ) {
            $this->json(['error' => 'Selecciona un barbero, servicio, fecha y hora válidos.'], 422);
        }

        $fechaValida = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        $erroresFecha = \DateTimeImmutable::getLastErrors();
        $horaValida = \DateTimeImmutable::createFromFormat('!H:i', $horaInicio);
        $erroresHora = \DateTimeImmutable::getLastErrors();
        if (!$fechaValida || !$horaValida
            || ($erroresFecha !== false && ($erroresFecha['warning_count'] || $erroresFecha['error_count']))
            || ($erroresHora !== false && ($erroresHora['warning_count'] || $erroresHora['error_count']))
            || $fechaValida->format('Y-m-d') !== $fecha
            || $horaValida->format('H:i') !== $horaInicio
        ) {
            $this->json(['error' => 'La fecha o la hora no son válidas.'], 422);
        }

        $barberoDisponible = false;
        foreach (Barbero::obtenerActivos() as $barbero) {
            if ((int) $barbero['id'] === (int) $barberoId) {
                $barberoDisponible = true;
                break;
            }
        }
        $opcionReservable = $this->buscarOpcionReservable($opcion);
        if (!$barberoDisponible || $opcionReservable === null) {
            $this->json(['error' => 'El barbero o servicio ya no está disponible.'], 422);
        }

        $duracion = (int) $opcionReservable['duracion_min'];
        $horaFin = $horaValida->modify("+{$duracion} minutes")->format('H:i');
        $disponible = HorarioBarbero::permiteCita((int) $barberoId, $fecha, $horaInicio, $horaFin)
            && !Cita::hayEmpalme((int) $barberoId, $fecha, $horaInicio, $horaFin);

        $this->json(['disponible' => $disponible]);
    }

    public function guardar(): void
    {
        if (!Auth::check() || Auth::rol() !== 'cliente' || empty($_SESSION['cliente_id'])) {
            $this->redirect('/dashboard');
        }

        Csrf::verificar($_POST['csrf_token'] ?? null);

        $barberoId = filter_var($_POST['barbero_id'] ?? '', FILTER_VALIDATE_INT);
        $opcion = $_POST['opcion'] ?? null;
        $fecha = trim((string) ($_POST['fecha'] ?? ''));
        $horaInicio = trim((string) ($_POST['hora_inicio'] ?? ''));

        if ($barberoId === false || $barberoId < 1 || !\is_string($opcion)
            || $fecha === '' || $horaInicio === ''
        ) {
            $_SESSION['flash_error'] = 'Completa todos los datos de la cita.';
            $this->redirect('/agendar');
        }

        $fechaValida = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        $erroresFecha = \DateTimeImmutable::getLastErrors();
        if (!$fechaValida || ($erroresFecha !== false && ($erroresFecha['warning'] || $erroresFecha['error']))
            || $fechaValida->format('Y-m-d') !== $fecha
            || $fechaValida->format('Y-m-d') < date('Y-m-d')
        ) {
            $_SESSION['flash_error'] = 'Selecciona una fecha válida, hoy o posterior.';
            $this->redirect('/agendar');
        }

        $horaValida = \DateTimeImmutable::createFromFormat('!H:i', $horaInicio);
        $erroresHora = \DateTimeImmutable::getLastErrors();
        if (!$horaValida || ($erroresHora !== false && ($erroresHora['warning'] || $erroresHora['error']))
            || $horaValida->format('H:i') !== $horaInicio
        ) {
            $_SESSION['flash_error'] = 'Selecciona una hora válida.';
            $this->redirect('/agendar');
        }

        $opcionReservable = $this->buscarOpcionReservable($opcion);

        $barberos = Barbero::obtenerActivos();
        $barberoDisponible = false;
        foreach ($barberos as $item) {
            if ((int) $item['id'] === (int) $barberoId) {
                $barberoDisponible = true;
                break;
            }
        }

        if ($opcionReservable === null || !$barberoDisponible) {
            $_SESSION['flash_error'] = 'El servicio, paquete o barbero seleccionado ya no está disponible.';
            $this->redirect('/agendar');
        }

        $duracion = (int) $opcionReservable['duracion_min'];
        $horaFin = $horaValida->modify("+{$duracion} minutes")->format('H:i');
        if (!HorarioBarbero::permiteCita((int) $barberoId, $fecha, $horaInicio, $horaFin)) {
            $_SESSION['flash_error'] = 'El barbero no ofrece servicio en ese día u horario.';
            $this->redirect('/agendar');
        }
        if (Cita::hayEmpalme((int) $barberoId, $fecha, $horaInicio, $horaFin)) {
            $_SESSION['flash_error'] = 'El horario seleccionado ya está ocupado.';
            $this->redirect('/agendar');
        }

        if (!Cita::crear(
            (int) $_SESSION['cliente_id'],
            (int) $barberoId,
            $opcionReservable['tipo'] === 'servicio' ? (int) $opcionReservable['id'] : null,
            $opcionReservable['tipo'] === 'paquete' ? (int) $opcionReservable['id'] : null,
            $fecha,
            $horaInicio,
            $horaFin,
            (float) $opcionReservable['precio']
        )) {
            $_SESSION['flash_error'] = 'No se pudo crear la cita. Inténtalo nuevamente.';
            $this->redirect('/agendar');
        }

        $_SESSION['flash_success'] = 'Tu cita fue agendada correctamente.';
        $this->redirect('/mis-citas');
    }

    public function misCitas(): void
    {
        if (!Auth::check() || Auth::rol() !== 'cliente' || empty($_SESSION['cliente_id'])) {
            $this->redirect('/dashboard');
        }

        $this->render('clientes.mis-citas', [
            'titulo' => 'Mis Citas',
            'citas' => Cita::obtenerPorCliente((int) $_SESSION['cliente_id']),
        ]);
    }

    public function cancelar(): void
    {
        if (!Auth::check() || Auth::rol() !== 'cliente' || empty($_SESSION['cliente_id'])) {
            $this->redirect('/dashboard');
        }

        Csrf::verificar($_POST['csrf_token'] ?? null);
        $citaId = filter_var($_POST['cita_id'] ?? '', FILTER_VALIDATE_INT);
        if ($citaId === false || $citaId < 1) {
            $_SESSION['flash_error'] = 'Cita no válida.';
            $this->redirect('/mis-citas');
        }

        if (!Cita::cancelarPorCliente(
            (int) $citaId,
            (int) $_SESSION['cliente_id'],
            (int) $_SESSION['user_id']
        )) {
            $_SESSION['flash_error'] = 'La cita ya no puede cancelarse.';
        } else {
            $_SESSION['flash_success'] = 'La cita fue cancelada correctamente.';
        }

        $this->redirect('/mis-citas');
    }

    public function eliminar(): void
    {
        if (!Auth::check() || Auth::rol() !== 'cliente' || empty($_SESSION['cliente_id'])) {
            $this->redirect('/dashboard');
        }

        Csrf::verificar($_POST['csrf_token'] ?? null);
        $citaId = filter_var($_POST['cita_id'] ?? '', FILTER_VALIDATE_INT);
        if ($citaId === false || $citaId < 1) {
            $_SESSION['flash_error'] = 'Cita no válida.';
            $this->redirect('/mis-citas');
        }

        if (Cita::eliminarPorCliente((int) $citaId, (int) $_SESSION['cliente_id'])) {
            $_SESSION['flash_success'] = 'La cita fue eliminada correctamente.';
        } else {
            $_SESSION['flash_error'] = 'La cita no existe o ya no se puede eliminar.';
        }

        $this->redirect('/mis-citas');
    }

    private function buscarOpcionReservable(string $opcion): ?array
    {
        if (!preg_match('/^(servicio|paquete):([1-9][0-9]*)$/D', $opcion, $coincidencias)) {
            return null;
        }

        $id = filter_var($coincidencias[2], FILTER_VALIDATE_INT);
        if ($id === false) {
            return null;
        }

        $tipo = $coincidencias[1];
        $catalogo = $tipo === 'servicio' ? Servicio::obtenerActivos() : Paquete::obtenerActivos();
        foreach ($catalogo as $item) {
            if ((int) $item['id'] === (int) $id && (int) $item['duracion_min'] > 0) {
                return [
                    'tipo' => $tipo,
                    'id' => (int) $id,
                    'precio' => (float) $item['precio'],
                    'duracion_min' => (int) $item['duracion_min'],
                ];
            }
        }

        return null;
    }
}