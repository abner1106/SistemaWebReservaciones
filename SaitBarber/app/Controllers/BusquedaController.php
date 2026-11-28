<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Barbero;
use App\Models\Busqueda;
use DateTimeImmutable;

final class BusquedaController extends Controller
{
    private const ESTADOS = ['pendiente', 'confirmada', 'rechazada', 'cancelada', 'completada'];

    public function index(): void
    {
        if (!Auth::check()) {
            $this->redirect('/login');
        }

        $rol = Auth::rol();
        $clienteId = null;
        $barberoId = null;
        if ($rol === 'cliente') {
            $clienteId = (int) ($_SESSION['cliente_id'] ?? 0);
            if ($clienteId < 1) {
                $this->redirect('/dashboard');
            }
        } elseif ($rol === 'barbero') {
            $barberoId = (int) ($_SESSION['barbero_id'] ?? 0);
            if ($barberoId < 1) {
                $this->redirect('/dashboard');
            }
        } elseif ($rol !== 'admin') {
            $this->redirect('/dashboard');
        }

        $errores = [];
        $textoInput = $_GET['q'] ?? '';
        $texto = \is_string($textoInput) ? trim($textoInput) : '';
        if (!\is_string($textoInput)) {
            $errores[] = 'El texto de búsqueda no es válido.';
        } elseif (\strlen($texto) > 200) {
            $errores[] = 'La búsqueda admite hasta 200 caracteres.';
        }

        $citaInput = $_GET['cita_id'] ?? '';
        $citaId = null;
        if (!\is_string($citaInput)) {
            $errores[] = 'El identificador de la cita no es válido.';
        } elseif ($citaInput !== '') {
            $citaId = filter_var($citaInput, FILTER_VALIDATE_INT);
            if ($citaId === false || $citaId < 1) {
                $errores[] = 'Escribe un identificador de cita válido.';
                $citaId = null;
            }
        }

        $desde = $this->fechaOpcional($_GET['desde'] ?? '', 'Desde', $errores);
        $hasta = $this->fechaOpcional($_GET['hasta'] ?? '', 'Hasta', $errores);
        if ($desde !== null && $hasta !== null && $desde > $hasta) {
            $errores[] = 'La fecha inicial no puede ser posterior a la fecha final.';
        }

        $estadoInput = $_GET['estado'] ?? '';
        $estado = \is_string($estadoInput) ? $estadoInput : '';
        if (!\is_string($estadoInput) || ($estado !== '' && !\in_array($estado, self::ESTADOS, true))) {
            $errores[] = 'Selecciona un estado válido.';
            $estado = '';
        }

        $barberoFiltro = null;
        if ($rol === 'admin') {
            $barberoInput = $_GET['barbero_id'] ?? '';
            if (!\is_string($barberoInput)) {
                $errores[] = 'El barbero seleccionado no es válido.';
            } elseif ($barberoInput !== '') {
                $barberoFiltro = filter_var($barberoInput, FILTER_VALIDATE_INT);
                if ($barberoFiltro === false || $barberoFiltro < 1) {
                    $errores[] = 'Selecciona un barbero válido.';
                    $barberoFiltro = null;
                }
            }
        }

        $ordenInput = $_GET['orden'] ?? 'fecha';
        $orden = \is_string($ordenInput) && \in_array($ordenInput, ['fecha', 'cliente', 'barbero', 'estado'], true)
            ? $ordenInput
            : 'fecha';
        $direccionInput = $_GET['direccion'] ?? 'desc';
        $direccion = \is_string($direccionInput) && \in_array($direccionInput, ['asc', 'desc'], true)
            ? $direccionInput
            : 'desc';

        $filtros = [
            'q' => $texto,
            'cita_id' => $citaId,
            'desde' => $desde,
            'hasta' => $hasta,
            'estado' => $estado,
            'barbero_id' => $barberoFiltro,
            'orden' => $orden,
            'direccion' => $direccion,
        ];
        $citas = $errores === []
            ? Busqueda::buscarCitas($filtros, $clienteId, $barberoId)
            : [];

        $this->render('busqueda.index', [
            'titulo' => 'Buscar citas',
            'rol' => $rol,
            'filtros' => $filtros,
            'errores' => $errores,
            'citas' => $citas,
            'barberos' => $rol === 'admin' ? Barbero::obtenerActivos() : [],
            'estados' => self::ESTADOS,
        ]);
    }

    private function fechaOpcional(mixed $valor, string $etiqueta, array &$errores): ?string
    {
        if ($valor === '') {
            return null;
        }
        if (!\is_string($valor)) {
            $errores[] = "La fecha «{$etiqueta}» no es válida.";
            return null;
        }

        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
        $detalles = DateTimeImmutable::getLastErrors();
        if ($fecha === false
            || ($detalles !== false && ($detalles['warning_count'] > 0 || $detalles['error_count'] > 0))
            || $fecha->format('Y-m-d') !== $valor
        ) {
            $errores[] = "La fecha «{$etiqueta}» no es válida.";
            return null;
        }

        return $fecha->format('Y-m-d');
    }
}