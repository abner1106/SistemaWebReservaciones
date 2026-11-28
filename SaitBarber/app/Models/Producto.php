<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Producto
{
    public static function obtenerTodos(): array
    {
        $sql = "SELECT id, nombre, precio_venta, stock, stock_minimo, activo
                FROM productos
                ORDER BY activo DESC, nombre";
        return Database::pdo()->query($sql)->fetchAll();
    }

    public static function obtenerActivos(): array
    {
        $stmt = Database::pdo()->query("SELECT * FROM productos WHERE activo = 1 AND stock > 0");
        return $stmt->fetchAll();
    }

    public static function obtenerCatalogo(): array
    {
        $sql = "SELECT id, nombre, stock, imagen
                FROM productos
                WHERE activo = 1
                ORDER BY nombre";
        return Database::pdo()->query($sql)->fetchAll();
    }

    public static function crear(array $datos): int
    {
        $sql = "INSERT INTO productos (categoria_id, nombre, precio_venta, stock, stock_minimo)
                VALUES (1, :nombre, :precio, :stock, 2)"; // ID 1 = Cabello por defecto
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([
            ':nombre' => $datos['nombre'],
            ':precio' => $datos['precio'],
            ':stock' => $datos['stock']
        ]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function actualizar(int $id, array $datos): bool
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare(
            'UPDATE productos
             SET nombre = ?, precio_venta = ?, stock = ?
             WHERE id = ?'
        );
        $stmt->execute([$datos['nombre'], $datos['precio'], $datos['stock'], $id]);
        if ($stmt->rowCount() > 0) {
            return true;
        }

        $existe = $pdo->prepare('SELECT 1 FROM productos WHERE id = ?');
        $existe->execute([$id]);
        return $existe->fetchColumn() !== false;
    }

    public static function desactivar(int $id): bool
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE productos SET activo = 0 WHERE id = ? AND activo = 1'
        );
        $stmt->execute([$id]);

        return $stmt->rowCount() === 1;
    }

    public static function activar(int $id): bool
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE productos SET activo = 1 WHERE id = ? AND activo = 0'
        );
        $stmt->execute([$id]);

        return $stmt->rowCount() === 1;
    }
}