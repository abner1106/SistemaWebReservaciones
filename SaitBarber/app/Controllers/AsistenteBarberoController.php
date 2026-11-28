<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Models\AsistenteBarbero;
use DateTimeImmutable;

final class AsistenteBarberoController extends Controller
{
    public function index(): void
    {
        if (!Auth::check() || Auth::rol() !== 'barbero' || empty($_SESSION['barbero_id'])) {
            $this->redirect('/dashboard');
        }

        $this->render('asistente.barbero', [
            'titulo' => 'Asistente de jornada',
        ]);
    }

    public function preguntar(): void
    {
        if (!Auth::check() || Auth::rol() !== 'barbero' || empty($_SESSION['barbero_id'])) {
            $this->json(['error' => 'Debes iniciar sesión como barbero para consultar.'], 401);
        }

        Csrf::verificar($_POST['csrf_token'] ?? null);
        $pregunta = $_POST['pregunta'] ?? '';
        if (!\is_string($pregunta) || trim($pregunta) === '' || \strlen($pregunta) > 300) {
            $this->json(['error' => 'Escribe una pregunta de hasta 300 caracteres.'], 422);
        }

        $barberoId = (int) $_SESSION['barbero_id'];
        $normalizada = self::normalizar($pregunta);
        if (self::esAgradecimiento($normalizada)) {
            $nombre = self::nombreCortoBarbero();
            $this->json([
                'reply' => "¡De nada, {$nombre}! Cuando quieras, aquí estoy para ayudarte con tus citas, ventas e inventario.",
            ]);
        }

        $hoy = new DateTimeImmutable('today');
        $esPreguntaHora = preg_match('/\b(hora|horas|horario|cuando)\b/', $normalizada) === 1;
        $fechaContexto = $esPreguntaHora ? self::fechaCitasEnContexto() : null;
        $fecha = self::fechaConsulta($normalizada, $hoy, $fechaContexto);
        if ($fecha === null) {
            $this->json(['error' => 'No reconocí esa fecha. Usa ayer, anteayer, mañana o una fecha como 27/11/2026.'], 422);
        }
        $fechaTexto = $fecha->format('Y-m-d');
        $cuando = self::etiquetaFecha($fecha, $hoy);

        if (str_contains($normalizada, 'cancel')) {
            $cancelaciones = AsistenteBarbero::cancelacionesPorFecha($barberoId, $fechaTexto);
            if ($cancelaciones === []) {
                $this->json(['reply' => "No hay cancelaciones registradas para {$cuando}."]);
            }

            $lineas = array_map(static function (array $cita): string {
                $canceladaEn = new DateTimeImmutable((string) $cita['cancelada_en']);
                $hora = $canceladaEn->format('H:i');
                return \sprintf(
                    '%s: %s; %s canceló esta cita a las %s (%s).',
                    (string) $cita['cliente'],
                    (string) $cita['servicio'],
                    (string) $cita['cancelado_por'],
                    $hora,
                    (string) $cita['rol']
                );
            }, $cancelaciones);
            $this->json(['reply' => "Cancelaciones ({$cuando}):\n" . implode("\n", $lineas)]);
        }

        if (str_contains($normalizada, 'producto') && preg_match('/vend|venta|compre|salio/', $normalizada) === 1) {
            $productos = AsistenteBarbero::productosVendidos($barberoId, $fechaTexto);
            if ($productos === []) {
                $this->json(['reply' => "No hay productos vendidos registrados para {$cuando}."]);
            }

            $lineas = array_map(
                static fn (array $producto): string => \sprintf(
                    '%s: %d unidades ($%s)',
                    (string) $producto['producto'],
                    (int) $producto['cantidad'],
                    number_format((float) $producto['total'], 2)
                ),
                $productos
            );
            $this->json(['reply' => "Productos vendidos ({$cuando}):\n" . implode("\n", $lineas)]);
        }

        if (str_contains($normalizada, 'stock') || str_contains($normalizada, 'existencia') || str_contains($normalizada, 'faltan')) {
            $productos = AsistenteBarbero::productosConStockBajo();
            if ($productos === []) {
                $this->json(['reply' => 'No hay productos activos por debajo de su mínimo de inventario.']);
            }

            $lineas = array_map(
                static fn (array $producto): string => \sprintf(
                    '%s: quedan %d (mínimo %d)',
                    (string) $producto['nombre'],
                    (int) $producto['stock'],
                    (int) $producto['stock_minimo']
                ),
                $productos
            );
            $this->json(['reply' => "Productos con stock bajo (inventario compartido):\n" . implode("\n", $lineas)]);
        }

        $esConsultaCitas = str_contains($normalizada, 'cita');
        if ($esConsultaCitas || $esPreguntaHora) {
            if ($esConsultaCitas) {
                $_SESSION['asistente_cita_contexto'] = [
                    'fecha' => $fechaTexto,
                    'consultada_en' => time(),
                ];
            }

            $citas = AsistenteBarbero::citasPorFecha($barberoId, $fechaTexto);
            $total = array_sum($citas);
            if ($total === 0) {
                $this->json(['reply' => self::nombreCortoBarbero() . ", no tienes citas agendadas para {$cuando}."]);
            }

            $detalle = [];
            foreach ([
                'pendiente' => ['pendiente', 'pendientes'],
                'confirmada' => ['confirmada', 'confirmadas'],
                'completada' => ['completada', 'completadas'],
                'cancelada' => ['cancelada', 'canceladas'],
                'rechazada' => ['rechazada', 'rechazadas'],
            ] as $estado => [$singular, $plural]) {
                $cantidad = $citas[$estado] ?? 0;
                if ($cantidad > 0) {
                    $detalle[] = $cantidad . ' ' . ($cantidad === 1 ? $singular : $plural);
                }
            }

            $agenda = AsistenteBarbero::agendaPorFecha($barberoId, $fechaTexto);
            $horarios = array_map(static function (array $cita): string {
                return \sprintf(
                    "• De %s a %s\n  Servicio: %s\n  Cliente: %s\n  Estado: %s",
                    self::horaAmigable((string) $cita['hora_inicio']),
                    self::horaAmigable((string) $cita['hora_fin']),
                    (string) $cita['servicio'],
                    (string) $cita['cliente'],
                    ucfirst((string) $cita['estado'])
                );
            }, $agenda);
            if ($horarios === []) {
                $horarios[] = 'No se encontró el detalle horario de esas citas.';
            }
            $estadoCitas = implode(', ', $detalle);
            $encabezado = \sprintf(
                '¡Hola, %s! Tienes %d %s %s (%s):',
                self::nombreCortoBarbero(),
                $total,
                $total === 1 ? 'cita' : 'citas',
                $cuando,
                $estadoCitas
            );
            $this->json(['reply' => $encabezado . "\n" . implode("\n", $horarios)]);
        }

        $ventas = AsistenteBarbero::resumenVentas($barberoId, $fechaTexto);
        if (str_contains($normalizada, 'corte') || str_contains($normalizada, 'servicio')) {
            $this->json(['reply' => \sprintf(
                'Cortes o servicios registrados (%s): %d.',
                $cuando,
                (int) $ventas['cortes']
            )]);
        }

        if (preg_match('/vend|gan|ingreso|dinero|total/', $normalizada) === 1) {
            $this->json(['reply' => \sprintf(
                'Ventas registradas (%s): $%s (importe bruto, no ganancia neta).',
                $cuando,
                number_format((float) $ventas['total_vendido'], 2)
            )]);
        }

        $this->json([
            'reply' => 'Puedo consultar citas, cancelaciones, cortes y ventas de hoy, ayer, anteayer, mañana o una fecha como 27/11/2026. También puedo revisar productos vendidos y stock bajo.',
        ]);
    }

    private static function fechaConsulta(
        string $pregunta,
        DateTimeImmutable $hoy,
        ?DateTimeImmutable $fechaPredeterminada = null
    ): ?DateTimeImmutable
    {
        if (preg_match('/(?<!\d)(\d{4}-\d{2}-\d{2}|\d{1,2}[\/-]\d{1,2}[\/-]\d{4})(?!\d)/', $pregunta, $coincidencia) === 1) {
            $valor = $coincidencia[1];
            $formato = preg_match('/^\d{4}-/', $valor) === 1 ? '!Y-m-d' : '!d-m-Y';
            $valorNormalizado = str_replace('/', '-', $valor);
            $fecha = DateTimeImmutable::createFromFormat($formato, $valorNormalizado);
            $errores = DateTimeImmutable::getLastErrors();

            if ($fecha === false
                || ($errores !== false && ($errores['warning_count'] > 0 || $errores['error_count'] > 0))
                || $fecha->format(substr($formato, 1)) !== $valorNormalizado
            ) {
                return null;
            }

            return $fecha;
        }

        if (str_contains($pregunta, 'anteayer')) {
            return $hoy->modify('-2 days');
        }
        if (str_contains($pregunta, 'ayer')) {
            return $hoy->modify('-1 day');
        }
        if (str_contains($pregunta, 'hoy')) {
            return $hoy;
        }
        if (str_contains($pregunta, 'manana')) {
            return $hoy->modify('+1 day');
        }

        return $fechaPredeterminada ?? $hoy;
    }

    private static function fechaCitasEnContexto(): ?DateTimeImmutable
    {
        $contexto = $_SESSION['asistente_cita_contexto'] ?? null;
        if (!\is_array($contexto)
            || !\is_string($contexto['fecha'] ?? null)
            || !\is_int($contexto['consultada_en'] ?? null)
            || time() - $contexto['consultada_en'] > 1800
        ) {
            return null;
        }

        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $contexto['fecha']);
        $errores = DateTimeImmutable::getLastErrors();
        if ($fecha === false
            || ($errores !== false && ($errores['warning_count'] > 0 || $errores['error_count'] > 0))
            || $fecha->format('Y-m-d') !== $contexto['fecha']
        ) {
            return null;
        }

        return $fecha;
    }

    private static function esAgradecimiento(string $pregunta): bool
    {
        return preg_match(
            '/^[¡¿\s]*(?:(?:a|ah|ok|okay|vale|muchas|mil)[,\s]+)*(?:gracias|te agradezco|se agradece)[.!?¡¿ ]*$/iu',
            $pregunta
        ) === 1;
    }

    private static function nombreCortoBarbero(): string
    {
        $nombre = $_SESSION['nombre'] ?? '';
        if (!\is_string($nombre) || trim($nombre) === '') {
            return 'barbero';
        }

        return explode(' ', trim($nombre), 2)[0];
    }

    private static function horaAmigable(string $hora): string
    {
        $hora = substr($hora, 0, 5);
        $fecha = DateTimeImmutable::createFromFormat('!H:i', $hora);
        $errores = DateTimeImmutable::getLastErrors();
        if ($fecha === false
            || ($errores !== false && ($errores['warning_count'] > 0 || $errores['error_count'] > 0))
        ) {
            return $hora;
        }

        $hora24 = (int) $fecha->format('G');
        $periodo = match (true) {
            $hora24 === 0 => 'de la medianoche',
            $hora24 < 6 => 'de la madrugada',
            $hora24 < 12 => 'de la mañana',
            $hora24 === 12 => 'del mediodía',
            $hora24 < 19 => 'de la tarde',
            default => 'de la noche',
        };
        return $fecha->format('H:i') . ' (' . $fecha->format('g:i') . ' ' . $periodo . ')';
    }

    private static function etiquetaFecha(DateTimeImmutable $fecha, DateTimeImmutable $hoy): string
    {
        return match ($fecha->format('Y-m-d')) {
            $hoy->format('Y-m-d') => 'hoy',
            $hoy->modify('-1 day')->format('Y-m-d') => 'ayer',
            $hoy->modify('-2 days')->format('Y-m-d') => 'anteayer',
            $hoy->modify('+1 day')->format('Y-m-d') => 'mañana',
            default => $fecha->format('d/m/Y'),
        };
    }

    private static function normalizar(string $texto): string
    {
        $texto = strtr(trim($texto), [
            'á' => 'a',
            'Á' => 'a',
            'é' => 'e',
            'É' => 'e',
            'í' => 'i',
            'Í' => 'i',
            'ó' => 'o',
            'Ó' => 'o',
            'ú' => 'u',
            'Ú' => 'u',
            'ñ' => 'n',
            'Ñ' => 'n',
        ]);
        return strtolower($texto);
    }
}
