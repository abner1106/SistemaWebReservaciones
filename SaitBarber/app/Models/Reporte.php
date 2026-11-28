<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Reporte
{
    public static function ingresosPorDia(string $desde, string $hasta, ?int $barberoId): array
    {
        $condiciones = ['v.fecha_hora >= ?', 'v.fecha_hora < DATE_ADD(?, INTERVAL 1 DAY)'];
        $parametros = [$desde, $hasta];
        if ($barberoId !== null) {
            $condiciones[] = 'v.barbero_id = ?';
            $parametros[] = $barberoId;
        }

        $sql = "SELECT DATE(v.fecha_hora) AS fecha,
                       COUNT(DISTINCT v.id) AS cantidad_ventas,
                       COALESCE(SUM(CASE WHEN vd.tipo = 'servicio' THEN vd.subtotal ELSE 0 END), 0) AS total_servicios,
                       COALESCE(SUM(CASE WHEN vd.tipo = 'producto' THEN vd.subtotal ELSE 0 END), 0) AS total_productos,
                       COALESCE(SUM(vd.subtotal), 0) AS total_dia
                FROM ventas v
                JOIN venta_detalle vd ON vd.venta_id = v.id
                WHERE " . implode(' AND ', $condiciones) . '
                GROUP BY DATE(v.fecha_hora)
                ORDER BY DATE(v.fecha_hora) ASC';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($parametros);

        return $stmt->fetchAll();
    }
}
