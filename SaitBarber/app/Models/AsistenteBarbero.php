<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DateTimeImmutable;

final class AsistenteBarbero
{
    public static function citasPorFecha(int $barberoId, string $fecha): array
    {
        $hasta = (new DateTimeImmutable($fecha))->modify('+1 day')->format('Y-m-d');
        $stmt = Database::pdo()->prepare(
            'SELECT estado, COUNT(*) AS cantidad
             FROM citas
             WHERE barbero_id = ? AND fecha >= ? AND fecha < ?
             GROUP BY estado'
        );
        $stmt->execute([$barberoId, $fecha, $hasta]);

        $resumen = [];
        foreach ($stmt->fetchAll() as $fila) {
            $resumen[(string) $fila['estado']] = (int) $fila['cantidad'];
        }

        return $resumen;
    }

    public static function agendaPorFecha(int $barberoId, string $fecha): array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT c.hora_inicio, c.hora_fin, c.estado,
                    cliente.nombre_completo AS cliente,
                    COALESCE(s.nombre, p.nombre, 'Servicio') AS servicio
             FROM citas c
             JOIN clientes cl ON cl.id = c.cliente_id
             JOIN usuarios cliente ON cliente.id = cl.usuario_id
             LEFT JOIN servicios s ON s.id = c.servicio_id
             LEFT JOIN paquetes p ON p.id = c.paquete_id
             WHERE c.barbero_id = ? AND c.fecha = ?
             ORDER BY c.hora_inicio, c.id"
        );
        $stmt->execute([$barberoId, $fecha]);
        return $stmt->fetchAll();
    }

    public static function cancelacionesPorFecha(int $barberoId, string $fecha): array
    {
        $desde = $fecha . ' 00:00:00';
        $hasta = (new DateTimeImmutable($desde))->modify('+1 day')->format('Y-m-d H:i:s');
        $stmt = Database::pdo()->prepare(
            "SELECT cliente.nombre_completo AS cliente,
                    autor.nombre_completo AS cancelado_por,
                    cc.rol,
                    cc.cancelada_en,
                    COALESCE(s.nombre, p.nombre, 'Servicio') AS servicio
             FROM cita_cancelaciones cc
             JOIN citas c ON c.id = cc.cita_id
             JOIN usuarios autor ON autor.id = cc.usuario_id
             JOIN clientes cl ON cl.id = c.cliente_id
             JOIN usuarios cliente ON cliente.id = cl.usuario_id
             LEFT JOIN servicios s ON s.id = c.servicio_id
             LEFT JOIN paquetes p ON p.id = c.paquete_id
             WHERE c.barbero_id = ? AND cc.cancelada_en >= ? AND cc.cancelada_en < ?
             ORDER BY cc.cancelada_en DESC"
        );
        $stmt->execute([$barberoId, $desde, $hasta]);
        return $stmt->fetchAll();
    }

    public static function resumenVentas(int $barberoId, string $fecha): array
    {
        $desde = $fecha . ' 00:00:00';
        $hasta = (new DateTimeImmutable($desde))->modify('+1 day')->format('Y-m-d H:i:s');
        $stmt = Database::pdo()->prepare(
            "SELECT (
                        SELECT COALESCE(SUM(total), 0)
                        FROM ventas
                        WHERE barbero_id = ? AND fecha_hora >= ? AND fecha_hora < ?
                    ) AS total_vendido,
                    (
                        SELECT COALESCE(SUM(vd.cantidad), 0)
                        FROM ventas v
                        JOIN venta_detalle vd ON vd.venta_id = v.id
                        WHERE v.barbero_id = ? AND v.fecha_hora >= ? AND v.fecha_hora < ?
                          AND vd.tipo = 'servicio'
                    ) AS cortes"
        );
        $stmt->execute([$barberoId, $desde, $hasta, $barberoId, $desde, $hasta]);
        return $stmt->fetch() ?: ['total_vendido' => 0, 'cortes' => 0];
    }

    public static function productosVendidos(int $barberoId, string $fecha): array
    {
        $desde = $fecha . ' 00:00:00';
        $hasta = (new DateTimeImmutable($desde))->modify('+1 day')->format('Y-m-d H:i:s');
        $stmt = Database::pdo()->prepare(
            "SELECT vd.descripcion AS producto,
                    SUM(vd.cantidad) AS cantidad,
                    SUM(vd.subtotal) AS total
             FROM ventas v
             JOIN venta_detalle vd ON vd.venta_id = v.id
             WHERE v.barbero_id = ? AND v.fecha_hora >= ? AND v.fecha_hora < ?
               AND vd.tipo = 'producto'
             GROUP BY vd.descripcion
             ORDER BY producto"
        );
        $stmt->execute([$barberoId, $desde, $hasta]);
        return $stmt->fetchAll();
    }

    public static function productosConStockBajo(): array
    {
        $stmt = Database::pdo()->query(
            'SELECT nombre, stock, stock_minimo
             FROM productos
             WHERE activo = 1 AND stock <= stock_minimo
             ORDER BY stock ASC, nombre'
        );
        return $stmt->fetchAll();
    }
}
