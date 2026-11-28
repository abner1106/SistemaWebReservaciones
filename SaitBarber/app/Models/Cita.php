<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Cita
{
    public static function obtenerPorCliente(int $clienteId): array
    {
        $sql = "SELECT c.*, u.nombre_completo AS barbero, COALESCE(s.nombre, p.nombre) AS servicio
                FROM citas c
                JOIN barberos b ON b.id = c.barbero_id
                JOIN usuarios u ON u.id = b.usuario_id
                LEFT JOIN servicios s ON s.id = c.servicio_id
                LEFT JOIN paquetes p ON p.id = c.paquete_id
                WHERE c.cliente_id = ?
                ORDER BY c.fecha DESC, c.hora_inicio DESC";
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$clienteId]);
        return $stmt->fetchAll();
    }

    public static function crear(
        int $clienteId,
        int $barberoId,
        ?int $servicioId,
        ?int $paqueteId,
        string $fecha,
        string $horaInicio,
        string $horaFin,
        float $precio
    ): bool {
        $stmt = Database::pdo()->prepare(
            "INSERT INTO citas
                (cliente_id, barbero_id, servicio_id, paquete_id, fecha, hora_inicio, hora_fin, estado, precio_acordado)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'pendiente', ?)"
        );
        return $stmt->execute([
            $clienteId,
            $barberoId,
            $servicioId,
            $paqueteId,
            $fecha,
            $horaInicio,
            $horaFin,
            $precio,
        ]);
    }

    public static function cancelarPorCliente(int $citaId, int $clienteId, int $usuarioId): bool
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "UPDATE citas
                 SET estado = 'cancelada'
                 WHERE id = ? AND cliente_id = ? AND estado IN ('pendiente', 'confirmada')"
            );
            $stmt->execute([$citaId, $clienteId]);
            if ($stmt->rowCount() !== 1) {
                $pdo->rollBack();
                return false;
            }

            $stmt = $pdo->prepare(
                "INSERT INTO cita_cancelaciones (cita_id, usuario_id, rol)
                 VALUES (?, ?, 'cliente')"
            );
            $stmt->execute([$citaId, $usuarioId]);
            $pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function eliminarPorCliente(int $citaId, int $clienteId): bool
    {
        $stmt = Database::pdo()->prepare(
            "DELETE FROM citas
             WHERE id = ? AND cliente_id = ? AND estado IN ('pendiente', 'confirmada')"
        );
        $stmt->execute([$citaId, $clienteId]);

        return $stmt->rowCount() === 1;
    }

    public static function obtenerPorBarbero(int $barberoId): array
    {
        $sql = "SELECT c.*, u.nombre_completo AS cliente, COALESCE(s.nombre, p.nombre) AS servicio
                FROM citas c
                JOIN clientes cl ON cl.id = c.cliente_id
                JOIN usuarios u ON u.id = cl.usuario_id
                LEFT JOIN servicios s ON s.id = c.servicio_id
                LEFT JOIN paquetes p ON p.id = c.paquete_id
                WHERE c.barbero_id = ?
                ORDER BY c.fecha ASC, c.hora_inicio ASC";
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$barberoId]);
        return $stmt->fetchAll();
    }

    public static function actualizarEstado(int $citaId, string $estado, int $barberoId, int $usuarioId): bool
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT estado FROM citas WHERE id = ? AND barbero_id = ? FOR UPDATE');
            $stmt->execute([$citaId, $barberoId]);
            $estadoAnterior = $stmt->fetchColumn();
            if ($estadoAnterior === false) {
                $pdo->rollBack();
                return false;
            }

            $stmt = $pdo->prepare('UPDATE citas SET estado = ? WHERE id = ? AND barbero_id = ?');
            $stmt->execute([$estado, $citaId, $barberoId]);
            if ($estado === 'cancelada' && $estadoAnterior !== 'cancelada') {
                $stmt = $pdo->prepare(
                    "INSERT INTO cita_cancelaciones (cita_id, usuario_id, rol)
                     VALUES (?, ?, 'barbero')"
                );
                $stmt->execute([$citaId, $usuarioId]);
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

    // Verifica si hay empalme de horario
    public static function hayEmpalme(int $barberoId, string $fecha, string $horaInicio, string $horaFin, ?int $excluirCitaId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM citas 
                WHERE barbero_id = :barbero 
                AND fecha = :fecha 
                AND estado IN ('pendiente', 'confirmada')
                AND (hora_inicio < :hora_fin AND hora_fin > :hora_inicio)";

        $params = [
            ':barbero' => $barberoId,
            ':fecha' => $fecha,
            ':hora_inicio' => $horaInicio,
            ':hora_fin' => $horaFin
        ];

        if ($excluirCitaId) {
            $sql .= " AND id != :excluir_id";
            $params[':excluir_id'] = $excluirCitaId;
        }

        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function reprogramar(int $citaId, int $barberoId, string $fecha, string $horaInicio, string $horaFin): bool
    {
        // Usamos una transacción para que sea seguro
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            if (!HorarioBarbero::permiteCita($barberoId, $fecha, $horaInicio, $horaFin)) {
                throw new \Exception('El nuevo horario queda fuera del horario de atención.');
            }
            if (self::hayEmpalme($barberoId, $fecha, $horaInicio, $horaFin, $citaId)) {
                throw new \Exception('El nuevo horario se empalma con otra cita.');
            }
            $sql = "UPDATE citas SET fecha = ?, hora_inicio = ?, hora_fin = ? WHERE id = ? AND barbero_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$fecha, $horaInicio, $horaFin, $citaId, $barberoId]);
            $pdo->commit();
            return true;
        } catch (\Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = $e->getMessage();
            return false;
        }
    }
}