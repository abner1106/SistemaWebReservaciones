<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Models\HorarioBarbero;
use DateTimeImmutable;

final class HorarioController extends Controller
{
    private const DIAS = [
        0 => 'Domingo',
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
    ];

    public function index(): void
    {
        if (!Auth::check() || Auth::rol() !== 'barbero' || empty($_SESSION['barbero_id'])) {
            $this->redirect('/dashboard');
        }

        $desde = date('Y-m-d');
        $hasta = date('Y-m-d', strtotime('+180 days'));
        $this->render('barberos.horario', [
            'titulo' => 'Mi horario',
            'dias' => self::DIAS,
            'horarios' => HorarioBarbero::obtenerSemanal((int) $_SESSION['barbero_id']),
            'excepciones' => HorarioBarbero::obtenerExcepciones(
                (int) $_SESSION['barbero_id'],
                $desde,
                $hasta
            ),
        ]);
    }

    public function guardarSemanal(): void
    {
        $barberoId = $this->barberoAutenticado();
        if ($barberoId === null) {
            $this->redirect('/dashboard');
        }
        Csrf::verificar($_POST['csrf_token'] ?? null);

        $entrada = $_POST['horario'] ?? null;
        if (!\is_array($entrada)) {
            $_SESSION['flash_error'] = 'Revisa los horarios semanales.';
            $this->redirect('/horario');
        }

        $horarios = [];
        foreach (self::DIAS as $dia => $_nombre) {
            $fila = $entrada[$dia] ?? [];
            if (!\is_array($fila) || ($fila['activo'] ?? '') !== '1') {
                continue;
            }

            $inicio = $this->validarHora($fila['inicio'] ?? null);
            $fin = $this->validarHora($fila['fin'] ?? null);
            if ($inicio === null || $fin === null || $inicio >= $fin) {
                $_SESSION['flash_error'] = 'Indica un horario válido para cada día abierto.';
                $this->redirect('/horario');
            }
            $horarios[$dia][] = ['inicio' => $inicio, 'fin' => $fin];
        }

        if (!HorarioBarbero::guardarSemanal($barberoId, $horarios)) {
            $_SESSION['flash_error'] = 'No se guardó: el nuevo horario dejaría citas pendientes fuera de servicio.';
        } else {
            $_SESSION['flash_success'] = 'Horario semanal actualizado.';
        }
        $this->redirect('/horario');
    }

    public function guardarExcepcion(): void
    {
        $barberoId = $this->barberoAutenticado();
        if ($barberoId === null) {
            $this->redirect('/dashboard');
        }
        Csrf::verificar($_POST['csrf_token'] ?? null);

        $fecha = $this->validarFecha($_POST['fecha'] ?? null);
        $tipo = $_POST['tipo'] ?? null;
        if ($fecha === null || !\in_array($tipo, ['cerrado', 'horario'], true)) {
            $_SESSION['flash_error'] = 'Selecciona una fecha y tipo de disponibilidad válidos.';
            $this->redirect('/horario');
        }

        $sinServicio = $tipo === 'cerrado';
        $inicio = $sinServicio ? null : $this->validarHora($_POST['inicio'] ?? null);
        $fin = $sinServicio ? null : $this->validarHora($_POST['fin'] ?? null);
        if (!$sinServicio && ($inicio === null || $fin === null || $inicio >= $fin)) {
            $_SESSION['flash_error'] = 'Indica un horario especial válido.';
            $this->redirect('/horario');
        }

        if (!HorarioBarbero::guardarExcepcion($barberoId, $fecha, $sinServicio, $inicio, $fin)) {
            $_SESSION['flash_error'] = 'No se guardó el cambio: dejaría citas pendientes fuera de servicio.';
            $this->redirect('/horario');
        }

        $_SESSION['flash_success'] = $sinServicio
            ? 'El día quedó marcado sin servicio.'
            : 'El horario especial quedó guardado.';
        $this->redirect('/horario');
    }

    public function eliminarExcepcion(): void
    {
        $barberoId = $this->barberoAutenticado();
        if ($barberoId === null) {
            $this->redirect('/dashboard');
        }
        Csrf::verificar($_POST['csrf_token'] ?? null);

        $fecha = $this->validarFecha($_POST['fecha'] ?? null);
        if ($fecha === null) {
            $_SESSION['flash_error'] = 'No se encontró el cambio de horario.';
        } else {
            $_SESSION['flash_success'] = HorarioBarbero::eliminarExcepcion($barberoId, $fecha)
                ? 'Se eliminó el cambio de horario.'
                : 'No se quitó el cambio porque no existe o dejaría citas fuera del horario semanal.';
        }
        $this->redirect('/horario');
    }

    private function barberoAutenticado(): ?int
    {
        if (!Auth::check() || Auth::rol() !== 'barbero' || empty($_SESSION['barbero_id'])) {
            return null;
        }
        return (int) $_SESSION['barbero_id'];
    }

    private function validarHora(mixed $valor): ?string
    {
        if (!\is_string($valor)) {
            return null;
        }
        $hora = DateTimeImmutable::createFromFormat('!H:i', $valor);
        $errores = DateTimeImmutable::getLastErrors();
        if (!$hora || ($errores !== false && ($errores['warning'] || $errores['error']))
            || $hora->format('H:i') !== $valor
        ) {
            return null;
        }
        return $valor;
    }

    private function validarFecha(mixed $valor): ?string
    {
        if (!\is_string($valor)) {
            return null;
        }
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
        $errores = DateTimeImmutable::getLastErrors();
        if (!$fecha || ($errores !== false && ($errores['warning'] || $errores['error']))
            || $fecha->format('Y-m-d') !== $valor
            || $valor < date('Y-m-d')
        ) {
            return null;
        }
        return $valor;
    }
}
