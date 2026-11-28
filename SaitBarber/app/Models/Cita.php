<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Cita
{
    public static function obtenerPorBarbero(int $barberoId): array
    {
        $sql = "SELECT c.*, u.nombre_completo AS cliente, s.nombre AS servicio 
                FROM citas c
                JOIN clientes cl ON cl.id = c.cliente_id
                JOIN usuarios u ON u.id = cl.usuario_id
                LEFT JOIN servicios s ON s.id = c.servicio_id
                WHERE c.barbero_id = ?
                ORDER BY c.fecha ASC, c.hora_inicio ASC";
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$barberoId]);
        return $stmt->fetchAll();
    }

    public static function actualizarEstado(int $citaId, string $estado, int $barberoId): bool
    {
        // Solo puede cambiar el estado si la cita le pertenece a este barbero
        $stmt = Database::pdo()->prepare("UPDATE citas SET estado = ? WHERE id = ? AND barbero_id = ?");
        return $stmt->execute([$estado, $citaId, $barberoId]);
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