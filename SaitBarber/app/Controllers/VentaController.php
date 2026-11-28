<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Models\Venta;
use App\Models\Producto;

final class VentaController extends Controller
{
    public function registrar(): void
    {
        if (!Auth::check() || Auth::rol() !== 'barbero')
            $this->redirect('/dashboard');

        $this->render('ventas.registrar', [
            'titulo' => 'Registrar Corte',
        ]);
    }

    public function registrarProductos(): void
    {
        if (!Auth::check() || Auth::rol() !== 'barbero')
            $this->redirect('/dashboard');

        $productos = Producto::obtenerActivos();
        $this->render('ventas.productos', [
            'titulo' => 'Venta de Productos',
            'productos' => $productos
        ]);
    }

    public function guardar(): void
    {
        if (!Auth::check() || Auth::rol() !== 'barbero')
            $this->redirect('/dashboard');
        Csrf::verificar($_POST['csrf_token'] ?? null);

        $montoCorte = (float) ($_POST['monto_corte'] ?? 0);
        $nombreCorte = trim($_POST['nombre_corte'] ?? '');
        $metodoPagoInput = $_POST['metodo_pago'] ?? '';
        $metodoPago = \is_string($metodoPagoInput) ? $metodoPagoInput : '';
        $productos = $_POST['productos'] ?? []; // Array de IDs
        if (!\is_array($productos)) {
            $_SESSION['flash_error'] = 'La lista de productos no es válida.';
            $this->redirect('/ventas/productos');
        }
        $rutaError = ($_POST['origen'] ?? '') === 'productos' ? '/ventas/productos' : '/ventas/registrar';

        $exito = Venta::registrar($_SESSION['barbero_id'], null, $montoCorte, $nombreCorte, $productos, (string) $metodoPago);

        if ($exito) {
            $_SESSION['flash_success'] = '¡Venta registrada con éxito!';
            $this->redirect('/ventas');
        } else {
            $this->redirect($rutaError);
        }
    }

    public function index(): void
    {
        if (!Auth::check() || Auth::rol() !== 'barbero')
            $this->redirect('/dashboard');

        $hoy = new \DateTimeImmutable('today');
        $periodoInput = $_GET['periodo'] ?? (isset($_GET['desde']) || isset($_GET['hasta']) ? 'personalizado' : 'hoy');
        $periodo = \is_string($periodoInput) ? $periodoInput : '';
        $periodosPermitidos = ['hoy', 'semana', 'quincena', 'mes', 'personalizado'];

        if (!\in_array($periodo, $periodosPermitidos, true)) {
            $_SESSION['flash_error'] = 'El periodo seleccionado no es válido.';
            $periodo = 'hoy';
        }

        switch ($periodo) {
            case 'semana':
                $desde = $hoy->modify('monday this week');
                $hasta = $hoy;
                break;
            case 'quincena':
                $diaInicio = (int) $hoy->format('j') <= 15 ? 1 : 16;
                $desde = $hoy->setDate((int) $hoy->format('Y'), (int) $hoy->format('n'), $diaInicio);
                $hasta = $hoy;
                break;
            case 'mes':
                $desde = $hoy->modify('first day of this month');
                $hasta = $hoy;
                break;
            case 'personalizado':
                $desdeInput = $_GET['desde'] ?? '';
                $hastaInput = $_GET['hasta'] ?? '';
                $desde = $this->parseDate(\is_string($desdeInput) ? $desdeInput : '');
                $hasta = $this->parseDate(\is_string($hastaInput) ? $hastaInput : '');
                if ($desde === null || $hasta === null || $desde > $hasta) {
                    $_SESSION['flash_error'] = 'Selecciona un rango de fechas válido.';
                    $periodo = 'hoy';
                    $desde = $hoy;
                    $hasta = $hoy;
                }
                break;
            default:
                $periodo = 'hoy';
                $desde = $hoy;
                $hasta = $hoy;
                break;
        }

        $desde = $desde->format('Y-m-d');
        $hasta = $hasta->format('Y-m-d');
        $ingresos = Venta::obtenerIngresos($_SESSION['barbero_id'], $desde, $hasta);
        $historial = Venta::historial($_SESSION['barbero_id'], $desde, $hasta);

        $this->render('ventas.index', [
            'titulo' => 'Mis Ganancias',
            'ingresos' => $ingresos,
            'historial' => $historial,
            'desde' => $desde,
            'hasta' => $hasta,
            'periodo' => $periodo
        ]);
    }

    private function parseDate(string $value): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();

        if ($date === false
            || $errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)
            || $date->format('Y-m-d') !== $value
        ) {
            return null;
        }

        return $date;
    }
}