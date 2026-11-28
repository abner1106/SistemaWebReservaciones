<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Venta
{
    public static function registrar(int $barberoId, ?int $clienteId, float $montoCorte, string $nombreCorte, array $productos, string $metodoPago = 'efectivo'): bool
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
            if (!is_finite($montoCorte) || $montoCorte < 0) {
                throw new \Exception('El monto del corte no es válido.');
            }

            if (!\in_array($metodoPago, ['efectivo', 'tarjeta', 'transferencia'], true)) {
                throw new \Exception('Selecciona un método de pago válido.');
            }

            $totalVenta = $montoCorte;
            $detalles = [];
            $cantidadProductos = 0;

            if ($montoCorte > 0) {
                $detalles[] = [
                    'tipo' => 'servicio',
                    'descripcion' => $nombreCorte ?: 'Corte de cabello',
                    'cantidad' => 1,
                    'precio_catalogo' => $montoCorte,
                    'precio_especial' => null,
                    'descuento_unitario' => 0,
                    'precio' => $montoCorte,
                    'subtotal' => $montoCorte
                ];
            }

            foreach ($productos as $productKey => $item) {
                $productoId = \is_array($item)
                    ? filter_var((string) $productKey, FILTER_VALIDATE_INT)
                    : filter_var((string) $item, FILTER_VALIDATE_INT);

                if ($productoId === false || $productoId < 1) {
                    throw new \Exception('Uno de los productos seleccionados no es válido.');
                }

                $esItemEstructurado = \is_array($item);
                $cantidadInput = $esItemEstructurado ? ($item['cantidad'] ?? null) : 1;
                $cantidad = filter_var($cantidadInput, FILTER_VALIDATE_INT);

                if ($cantidad === false || $cantidad < 1) {
                    throw new \Exception('La cantidad debe ser al menos una unidad.');
                }

                $precioEspecial = null;
                $descuentoUnitario = 0.0;

                if ($esItemEstructurado) {
                    $precioEspecialInput = $item['precio_especial'] ?? '';
                    $descuentoInput = $item['descuento'] ?? '0';

                    if (!\is_scalar($precioEspecialInput) || !\is_scalar($descuentoInput)) {
                        throw new \Exception('El precio especial o descuento no es válido.');
                    }

                    $precioEspecialInput = trim((string) $precioEspecialInput);
                    $descuentoInput = trim((string) $descuentoInput);

                    if ($precioEspecialInput !== '') {
                        if (!is_numeric($precioEspecialInput) || !is_finite((float) $precioEspecialInput) || (float) $precioEspecialInput <= 0) {
                            throw new \Exception('El precio especial debe ser mayor que cero.');
                        }
                        $precioEspecial = round((float) $precioEspecialInput, 2);
                    }

                    if ($descuentoInput === '' || !is_numeric($descuentoInput) || !is_finite((float) $descuentoInput) || (float) $descuentoInput < 0) {
                        throw new \Exception('El descuento por unidad debe ser un importe válido.');
                    }
                    $descuentoUnitario = round((float) $descuentoInput, 2);
                }

                $stmt = $pdo->prepare('SELECT * FROM productos WHERE id = ? AND activo = 1 FOR UPDATE');
                $stmt->execute([$productoId]);
                $producto = $stmt->fetch();

                if (!$producto) {
                    throw new \Exception('Uno de los productos seleccionados ya no está disponible.');
                }

                if ((int) $producto['stock'] < $cantidad) {
                    throw new \Exception("Stock insuficiente para {$producto['nombre']}.");
                }

                $precioCatalogo = round((float) $producto['precio_venta'], 2);
                $precioBase = $precioEspecial ?? $precioCatalogo;
                if ($precioBase <= 0 || $descuentoUnitario >= $precioBase) {
                    throw new \Exception("El descuento de {$producto['nombre']} debe ser menor que su precio.");
                }

                $precioFinal = round($precioBase - $descuentoUnitario, 2);
                $subtotal = round($precioFinal * $cantidad, 2);
                $totalVenta = round($totalVenta + $subtotal, 2);
                $detalles[] = [
                    'tipo' => 'producto',
                    'producto_id' => $productoId,
                    'descripcion' => $producto['nombre'],
                    'cantidad' => $cantidad,
                    'precio_catalogo' => $precioCatalogo,
                    'precio_especial' => $precioEspecial,
                    'descuento_unitario' => $descuentoUnitario,
                    'precio' => $precioFinal,
                    'subtotal' => $subtotal
                ];

                $pdo->prepare('UPDATE productos SET stock = stock - ? WHERE id = ?')
                    ->execute([$cantidad, $productoId]);
                $cantidadProductos++;
            }

            if ($totalVenta <= 0) {
                throw new \Exception('La venta debe ser mayor a 0.');
            }

            $tipoVenta = ($cantidadProductos > 0 && $montoCorte > 0)
                ? 'mixta'
                : ($montoCorte > 0 ? 'servicio' : 'producto');
            $stmt = $pdo->prepare("INSERT INTO ventas (barbero_id, cliente_id, tipo, total, metodo_pago) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$barberoId, $clienteId, $tipoVenta, $totalVenta, $metodoPago]);
            $ventaId = $pdo->lastInsertId();

            $stmtDet = $pdo->prepare(
                'INSERT INTO venta_detalle
                    (venta_id, tipo, producto_id, descripcion, cantidad, precio_catalogo, precio_especial, descuento_unitario, precio_unitario, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($detalles as $d) {
                $stmtDet->execute([
                    $ventaId,
                    $d['tipo'],
                    $d['producto_id'] ?? null,
                    $d['descripcion'],
                    $d['cantidad'],
                    $d['precio_catalogo'],
                    $d['precio_especial'],
                    $d['descuento_unitario'],
                    $d['precio'],
                    $d['subtotal']
                ]);
            }

            $pdo->commit();
            return true;

        } catch (\Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['flash_error'] = $e->getMessage();
            return false;
        }
    }

    public static function obtenerIngresos(int $barberoId, string $desde, string $hasta): array
    {
        $sql = "SELECT
                    COALESCE(SUM(CASE WHEN vd.tipo = 'servicio' THEN vd.subtotal ELSE 0 END), 0) AS total_servicios,
                    COALESCE(SUM(CASE WHEN vd.tipo = 'producto' THEN vd.subtotal ELSE 0 END), 0) AS total_productos,
                    COALESCE(SUM(vd.subtotal), 0) AS total_general
                FROM ventas v
                JOIN venta_detalle vd ON vd.venta_id = v.id
                WHERE v.barbero_id = ? AND DATE(v.fecha_hora) BETWEEN ? AND ?";
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$barberoId, $desde, $hasta]);
        return $stmt->fetch() ?: ['total_servicios' => 0, 'total_productos' => 0, 'total_general' => 0];
    }

    public static function ingresosGlobales(): array
    {
        $sql = "SELECT
                    COALESCE(SUM(CASE WHEN vd.tipo = 'servicio' THEN vd.subtotal ELSE 0 END), 0) AS total_servicios,
                    COALESCE(SUM(CASE WHEN vd.tipo = 'producto' THEN vd.subtotal ELSE 0 END), 0) AS total_productos,
                    COALESCE(SUM(vd.subtotal), 0) AS total_general
                FROM ventas v
                JOIN venta_detalle vd ON vd.venta_id = v.id";
        $stmt = Database::pdo()->query($sql);
        return $stmt->fetch() ?: ['total_servicios' => 0, 'total_productos' => 0, 'total_general' => 0];
    }

    public static function historial(int $barberoId, string $desde, string $hasta): array
    {
        $sql = "SELECT v.*, u.nombre_completo AS cliente_nombre
                FROM ventas v
                LEFT JOIN clientes c ON c.id = v.cliente_id
                LEFT JOIN usuarios u ON u.id = c.usuario_id
                WHERE v.barbero_id = ? AND DATE(v.fecha_hora) BETWEEN ? AND ?
                ORDER BY v.fecha_hora DESC LIMIT 20";
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$barberoId, $desde, $hasta]);
        $ventas = $stmt->fetchAll();

        if ($ventas === []) {
            return [];
        }

        $ventaIds = array_column($ventas, 'id');
        $placeholders = implode(',', array_fill(0, \count($ventaIds), '?'));
        $detalleStmt = Database::pdo()->prepare(
            "SELECT venta_id, descripcion, cantidad
             FROM venta_detalle
             WHERE tipo = 'producto' AND venta_id IN ($placeholders)
             ORDER BY venta_id"
        );
        $detalleStmt->execute($ventaIds);

        $productosPorVenta = [];
        foreach ($detalleStmt->fetchAll() as $detalle) {
            $productosPorVenta[$detalle['venta_id']][] = [
                'descripcion' => $detalle['descripcion'],
                'cantidad' => (int) $detalle['cantidad']
            ];
        }

        foreach ($ventas as &$venta) {
            $venta['productos'] = $productosPorVenta[$venta['id']] ?? [];
        }
        unset($venta);

        return $ventas;
    }
}