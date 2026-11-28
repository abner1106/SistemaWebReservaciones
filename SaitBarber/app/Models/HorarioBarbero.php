<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DateTimeImmutable;

final class HorarioBarbero
{
    public static function obtenerSemanal(int $barberoId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT dia_semana, hora_inicio, hora_fin
             FROM horarios_barbero
             WHERE barbero_id = ?
             ORDER BY dia_semana, hora_inicio'
        );
        $stmt->execute([$barberoId]);

        $horarios = [];
        foreach ($stmt->fetchAll() as $fila) {
            $horarios[(int) $fila['dia_semana']][] = [
                'inicio' => substr((string) $fila['hora_inicio'], 0, 5),
                'fin' => substr((string) $fila['hora_fin'], 0, 5),
            ];
        }

        return $horarios;
    }

    public static function obtenerExcepciones(int $barberoId, string $desde, string $hasta): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT fecha, sin_servicio, hora_inicio, hora_fin
             FROM excepciones_horario_barbero
             WHERE barbero_id = ? AND fecha BETWEEN ? AND ?
             ORDER BY fecha'
        );
        $stmt->execute([$barberoId, $desde, $hasta]);
        return $stmt->fetchAll();
    }

    public static function disponibilidadMes(
        int $barberoId,
        string $desde,
        string $hasta,
        int $duracion
    ): array {
        $semanal = self::obtenerSemanal($barberoId);
        $excepciones = [];
        foreach (self::obtenerExcepciones($barberoId, $desde, $hasta) as $excepcion) {
            $excepciones[(string) $excepcion['fecha']] = $excepcion;
        }

        $stmt = Database::pdo()->prepare(
            "SELECT fecha, hora_inicio, hora_fin
             FROM citas
             WHERE barbero_id = ? AND fecha BETWEEN ? AND ?
               AND estado IN ('pendiente', 'confirmada')
             ORDER BY fecha, hora_inicio"
        );
        $stmt->execute([$barberoId, $desde, $hasta]);
        $citas = [];
        foreach ($stmt->fetchAll() as $cita) {
            $citas[(string) $cita['fecha']][] = [
                'inicio' => self::minutos((string) $cita['hora_inicio']),
                'fin' => self::minutos((string) $cita['hora_fin']),
            ];
        }

        $dias = [];
        $fecha = new DateTimeImmutable($desde);
        $ultimoDia = new DateTimeImmutable($hasta);
        while ($fecha <= $ultimoDia) {
            $clave = $fecha->format('Y-m-d');
            $excepcion = $excepciones[$clave] ?? null;
            if ($excepcion !== null) {
                $intervalos = (int) $excepcion['sin_servicio'] === 1
                    ? []
                    : [[
                        'inicio' => substr((string) $excepcion['hora_inicio'], 0, 5),
                        'fin' => substr((string) $excepcion['hora_fin'], 0, 5),
                    ]];
            } else {
                $intervalos = $semanal[(int) $fecha->format('w')] ?? [];
            }

            $horas = [];
            foreach ($intervalos as $intervalo) {
                $inicio = self::minutos((string) $intervalo['inicio']);
                $fin = self::minutos((string) $intervalo['fin']);
                for ($minuto = $inicio; $minuto + $duracion <= $fin; $minuto += 30) {
                    if ($clave === date('Y-m-d')
                        && $minuto <= ((int) date('H') * 60 + (int) date('i'))
                    ) {
                        continue;
                    }
                    $horaFin = $minuto + $duracion;
                    $ocupado = false;
                    foreach ($citas[$clave] ?? [] as $cita) {
                        if ($cita['inicio'] < $horaFin && $cita['fin'] > $minuto) {
                            $ocupado = true;
                            break;
                        }
                    }
                    if (!$ocupado) {
                        $horas[] = \sprintf('%02d:%02d', intdiv($minuto, 60), $minuto % 60);
                    }
                }
            }

            $dias[$clave] = [
                'estado' => $intervalos === [] ? 'cerrado' : ($horas === [] ? 'lleno' : 'disponible'),
                'horas' => $horas,
                'ocupadas' => array_map(
                    static fn (array $cita): string => \sprintf(
                        '%02d:%02d-%02d:%02d',
                        intdiv($cita['inicio'], 60),
                        $cita['inicio'] % 60,
                        intdiv($cita['fin'], 60),
                        $cita['fin'] % 60
                    ),
                    $citas[$clave] ?? []
                ),
                'especial' => $excepcion !== null,
            ];
            $fecha = $fecha->modify('+1 day');
        }

        return $dias;
    }

    public static function permiteCita(
        int $barberoId,
        string $fecha,
        string $horaInicio,
        string $horaFin
    ): bool {
        $stmt = Database::pdo()->prepare(
            'SELECT sin_servicio, hora_inicio, hora_fin
             FROM excepciones_horario_barbero
             WHERE barbero_id = ? AND fecha = ?'
        );
        $stmt->execute([$barberoId, $fecha]);
        $excepcion = $stmt->fetch();
        if ($excepcion && (int) $excepcion['sin_servicio'] === 1) {
            return false;
        }

        if ($excepcion) {
            $intervalos = [[
                'inicio' => substr((string) $excepcion['hora_inicio'], 0, 5),
                'fin' => substr((string) $excepcion['hora_fin'], 0, 5),
            ]];
        } else {
            $dia = (int) (new DateTimeImmutable($fecha))->format('w');
            $intervalos = self::obtenerSemanal($barberoId)[$dia] ?? [];
        }

        $inicio = self::minutos($horaInicio);
        $fin = self::minutos($horaFin);
        foreach ($intervalos as $intervalo) {
            $apertura = self::minutos((string) $intervalo['inicio']);
            $cierre = self::minutos((string) $intervalo['fin']);
            if ($inicio >= $apertura && $fin <= $cierre) {
                return true;
            }
        }

        return false;
    }

    public static function guardarSemanal(int $barberoId, array $horarios): bool
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $delete = $pdo->prepare('DELETE FROM horarios_barbero WHERE barbero_id = ?');
            $delete->execute([$barberoId]);

            $insert = $pdo->prepare(
                'INSERT INTO horarios_barbero (barbero_id, dia_semana, hora_inicio, hora_fin)
                 VALUES (?, ?, ?, ?)'
            );
            foreach ($horarios as $dia => $intervalos) {
                foreach ($intervalos as $intervalo) {
                    $insert->execute([$barberoId, $dia, $intervalo['inicio'], $intervalo['fin']]);
                }
            }

            if (!self::citasFuturasDentroDeHorario($barberoId)) {
                $pdo->rollBack();
                return false;
            }

            $pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function guardarExcepcion(
        int $barberoId,
        string $fecha,
        bool $sinServicio,
        ?string $horaInicio,
        ?string $horaFin
    ): bool {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO excepciones_horario_barbero
                    (barbero_id, fecha, sin_servicio, hora_inicio, hora_fin)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    sin_servicio = VALUES(sin_servicio),
                    hora_inicio = VALUES(hora_inicio),
                    hora_fin = VALUES(hora_fin)'
            );
            $stmt->execute([
                $barberoId,
                $fecha,
                $sinServicio ? 1 : 0,
                $sinServicio ? null : $horaInicio,
                $sinServicio ? null : $horaFin,
            ]);

            if (!self::citasFuturasDentroDeHorario($barberoId)) {
                $pdo->rollBack();
                return false;
            }

            $pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function eliminarExcepcion(int $barberoId, string $fecha): bool
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'DELETE FROM excepciones_horario_barbero WHERE barbero_id = ? AND fecha = ?'
            );
            $stmt->execute([$barberoId, $fecha]);
            if ($stmt->rowCount() === 0) {
                $pdo->rollBack();
                return false;
            }
            if (!self::citasFuturasDentroDeHorario($barberoId)) {
                $pdo->rollBack();
                return false;
            }
            $pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function citasFuturasDentroDeHorario(int $barberoId): bool
    {
        $stmt = Database::pdo()->prepare(
            "SELECT fecha, hora_inicio, hora_fin
             FROM citas
             WHERE barbero_id = ?
               AND (fecha > ? OR (fecha = ? AND hora_fin > ?))
               AND estado IN ('pendiente', 'confirmada')"
        );
        $hoy = date('Y-m-d');
        $stmt->execute([$barberoId, $hoy, $hoy, date('H:i:s')]);
        foreach ($stmt->fetchAll() as $cita) {
            if (!self::permiteCita(
                $barberoId,
                (string) $cita['fecha'],
                substr((string) $cita['hora_inicio'], 0, 5),
                substr((string) $cita['hora_fin'], 0, 5)
            )) {
                return false;
            }
        }

        return true;
    }

    private static function minutos(string $hora): int
    {
        [$horas, $minutos] = array_map('intval', explode(':', substr($hora, 0, 5)));
        return $horas * 60 + $minutos;
    }
}
