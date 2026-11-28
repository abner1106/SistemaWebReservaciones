<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Barbero;
use App\Models\Reporte;
use DateTimeImmutable;

final class ReporteController extends Controller
{
    public function ganancias(): void
    {
        if (!Auth::check() || !\in_array(Auth::rol(), ['admin', 'barbero'], true)) {
            $this->redirect('/dashboard');
        }

        $rol = Auth::rol();
        $hoy = new DateTimeImmutable('today');
        $inicioMes = $hoy->modify('first day of this month')->format('Y-m-d');
        $hoyTexto = $hoy->format('Y-m-d');

        $desdeInput = $_GET['desde'] ?? $inicioMes;
        $hastaInput = $_GET['hasta'] ?? $hoyTexto;
        $desdeTexto = \is_string($desdeInput) ? $desdeInput : '';
        $hastaTexto = \is_string($hastaInput) ? $hastaInput : '';
        $errores = [];
        $desde = $this->validarFecha($desdeInput, 'inicial', $errores);
        $hasta = $this->validarFecha($hastaInput, 'final', $errores);
        if ($desde !== null && $hasta !== null && $desde > $hasta) {
            $errores[] = 'La fecha inicial no puede ser posterior a la fecha final.';
        }

        $barberoId = null;
        if ($rol === 'barbero') {
            $barberoId = (int) ($_SESSION['barbero_id'] ?? 0);
            if ($barberoId < 1) {
                $this->redirect('/dashboard');
            }
        } else {
            $barberoInput = $_GET['barbero_id'] ?? '';
            if (!\is_string($barberoInput)) {
                $errores[] = 'El barbero seleccionado no es válido.';
            } elseif ($barberoInput !== '') {
                $barberoId = filter_var($barberoInput, FILTER_VALIDATE_INT);
                if ($barberoId === false || $barberoId < 1) {
                    $errores[] = 'Selecciona un barbero válido.';
                    $barberoId = null;
                }
            }
        }

        $dias = $errores === [] && $desde !== null && $hasta !== null
            ? Reporte::ingresosPorDia($desde, $hasta, $barberoId)
            : [];
        $totales = [
            'ventas' => 0,
            'servicios' => 0.0,
            'productos' => 0.0,
            'general' => 0.0,
        ];
        foreach ($dias as $dia) {
            $totales['ventas'] += (int) $dia['cantidad_ventas'];
            $totales['servicios'] += (float) $dia['total_servicios'];
            $totales['productos'] += (float) $dia['total_productos'];
            $totales['general'] += (float) $dia['total_dia'];
        }

        $barberos = $rol === 'admin' ? Barbero::obtenerActivos() : [];
        $barberoNombre = $rol === 'barbero' ? (string) ($_SESSION['nombre'] ?? 'Barbero') : 'Todos los barberos';
        if ($rol === 'admin' && $barberoId !== null) {
            foreach ($barberos as $barbero) {
                if ((int) $barbero['id'] === $barberoId) {
                    $barberoNombre = (string) $barbero['nombre_completo'];
                    break;
                }
            }
        }

        $this->render('reportes.ganancias', [
            'titulo' => 'Reporte de ganancias',
            'desde' => $desdeTexto,
            'hasta' => $hastaTexto,
            'barberoId' => $barberoId,
            'barberos' => $barberos,
            'barberoNombre' => $barberoNombre,
            'esAdmin' => $rol === 'admin',
            'errores' => $errores,
            'dias' => $dias,
            'totales' => $totales,
        ]);
    }

    private function validarFecha(mixed $valor, string $etiqueta, array &$errores): ?string
    {
        if (!\is_string($valor)) {
            $errores[] = "La fecha {$etiqueta} no es válida.";
            return null;
        }

        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
        $detalles = DateTimeImmutable::getLastErrors();
        if ($fecha === false
            || ($detalles !== false && ($detalles['warning_count'] > 0 || $detalles['error_count'] > 0))
            || $fecha->format('Y-m-d') !== $valor
        ) {
            $errores[] = "La fecha {$etiqueta} no es válida.";
            return null;
        }

        return $fecha->format('Y-m-d');
    }
}