<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Busqueda
{
    public static function buscarCitas(
        array $filtros,
        ?int $clienteId = null,
        ?int $barberoId = null
    ): array {
        $condiciones = [];
        $parametros = [];

        if ($clienteId !== null) {
            $condiciones[] = 'c.cliente_id = ?';
            $parametros[] = $clienteId;
        } elseif ($barberoId !== null) {
            $condiciones[] = 'c.barbero_id = ?';
            $parametros[] = $barberoId;
        }

        if (($filtros['cita_id'] ?? null) !== null) {
            $condiciones[] = 'c.id = ?';
            $parametros[] = $filtros['cita_id'];
        }

        $texto = (string) ($filtros['q'] ?? '');
        if ($texto !== '') {
            $termino = '%' . strtr($texto, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $condiciones[] = "(cliente.nombre_completo LIKE ? ESCAPE '!'
                OR barbero.nombre_completo LIKE ? ESCAPE '!'
                OR COALESCE(s.nombre, p.nombre, '') LIKE ? ESCAPE '!'
                OR c.estado LIKE ? ESCAPE '!')";
            array_push($parametros, $termino, $termino, $termino, $termino);
        }

        if (($filtros['desde'] ?? null) !== null) {
            $condiciones[] = 'c.fecha >= ?';
            $parametros[] = $filtros['desde'];
        }
        if (($filtros['hasta'] ?? null) !== null) {
            $condiciones[] = 'c.fecha <= ?';
            $parametros[] = $filtros['hasta'];
        }
        if (($filtros['estado'] ?? '') !== '') {
            $condiciones[] = 'c.estado = ?';
            $parametros[] = $filtros['estado'];
        }
        if (($filtros['barbero_id'] ?? null) !== null) {
            $condiciones[] = 'c.barbero_id = ?';
            $parametros[] = $filtros['barbero_id'];
        }

        $columnasOrden = [
            'fecha' => 'c.fecha',
            'cliente' => 'cliente.nombre_completo',
            'barbero' => 'barbero.nombre_completo',
            'estado' => 'c.estado',
        ];
        $orden = $columnasOrden[$filtros['orden'] ?? 'fecha'] ?? $columnasOrden['fecha'];
        $direccion = ($filtros['direccion'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
        $where = $condiciones === [] ? '' : 'WHERE ' . implode(' AND ', $condiciones);

        $sql = "SELECT c.id, c.fecha, c.hora_inicio, c.hora_fin, c.estado, c.precio_acordado,
                       cliente.nombre_completo AS cliente_nombre,
                       barbero.nombre_completo AS barbero_nombre,
                       COALESCE(s.nombre, p.nombre, 'N/A') AS servicio_nombre
                FROM citas c
                JOIN clientes cl ON cl.id = c.cliente_id
                JOIN usuarios cliente ON cliente.id = cl.usuario_id
                JOIN barberos b ON b.id = c.barbero_id
                JOIN usuarios barbero ON barbero.id = b.usuario_id
                LEFT JOIN servicios s ON s.id = c.servicio_id
                LEFT JOIN paquetes p ON p.id = c.paquete_id
                {$where}
                ORDER BY {$orden} {$direccion}, c.id DESC";
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($parametros);

        return $stmt->fetchAll();
    }
}
