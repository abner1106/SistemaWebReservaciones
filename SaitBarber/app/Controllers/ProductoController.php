<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Models\Producto;
use PDOException;

final class ProductoController extends Controller
{
    private const STOCK_MAXIMO = 1000000;
    private const PRECIO_MAXIMO = 99999999.99;

    public function index(): void
    {
        if (!Auth::check() || Auth::rol() !== 'barbero') {
            $this->redirect('/dashboard');
        }

        $productos = Producto::obtenerTodos();
        $this->render('productos.index', ['titulo' => 'Mis Productos', 'productos' => $productos]);
    }

    public function guardar(): void
    {
        $this->verificarBarbero();
        $this->verificarCsrf();
        $datos = $this->validarDatos();
        if ($datos === null) {
            $this->redirect('/productos');
            return;
        }

        try {
            Producto::crear($datos);
        } catch (PDOException $e) {
            error_log('Error al crear un producto: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'No se pudo agregar el producto. Inténtalo de nuevo.';
            $this->redirect('/productos');
        }

        $_SESSION['flash_success'] = 'Producto agregado.';
        $this->redirect('/productos');
    }

    public function actualizar(): void
    {
        $this->verificarBarbero();
        $this->verificarCsrf();
        $datos = $this->validarDatos();
        $productoId = filter_var($_POST['producto_id'] ?? '', FILTER_VALIDATE_INT);
        if ($datos === null || $productoId === false || $productoId < 1) {
            $_SESSION['flash_error'] = 'Revisa los datos del producto.';
            $this->redirect('/productos');
            return;
        }

        try {
            if (!Producto::actualizar((int) $productoId, $datos)) {
                $_SESSION['flash_error'] = 'El producto ya no existe.';
                $this->redirect('/productos');
            }
        } catch (PDOException $e) {
            error_log('Error al actualizar un producto: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'No se pudo actualizar el producto. Inténtalo de nuevo.';
            $this->redirect('/productos');
        }

        $_SESSION['flash_success'] = 'Producto actualizado.';
        $this->redirect('/productos');
    }

    public function eliminar(): void
    {
        $this->verificarBarbero();
        $this->verificarCsrf();
        $productoId = filter_var($_POST['producto_id'] ?? '', FILTER_VALIDATE_INT);
        if ($productoId === false || $productoId < 1) {
            $_SESSION['flash_error'] = 'Producto no válido.';
            $this->redirect('/productos');
            return;
        }

        try {
            if (!Producto::desactivar((int) $productoId)) {
                $_SESSION['flash_error'] = 'El producto ya estaba eliminado o no existe.';
                $this->redirect('/productos');
            }
        } catch (PDOException $e) {
            error_log('Error al eliminar un producto: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'No se pudo eliminar el producto. Inténtalo de nuevo.';
            $this->redirect('/productos');
        }

        $_SESSION['flash_success'] = 'Producto eliminado del catálogo.';
        $this->redirect('/productos');
    }

    public function activar(): void
    {
        $this->verificarBarbero();
        $this->verificarCsrf();
        $productoId = filter_var($_POST['producto_id'] ?? '', FILTER_VALIDATE_INT);
        if ($productoId === false || $productoId < 1) {
            $_SESSION['flash_error'] = 'Producto no válido.';
            $this->redirect('/productos');
            return;
        }

        try {
            if (!Producto::activar((int) $productoId)) {
                $_SESSION['flash_error'] = 'El producto ya estaba activo o no existe.';
                $this->redirect('/productos');
            }
        } catch (PDOException $e) {
            error_log('Error al reactivar un producto: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'No se pudo reactivar el producto. Inténtalo de nuevo.';
            $this->redirect('/productos');
        }

        $_SESSION['flash_success'] = 'Producto reactivado.';
        $this->redirect('/productos');
    }

    private function verificarBarbero(): void
    {
        if (!Auth::check() || Auth::rol() !== 'barbero') {
            $this->redirect('/dashboard');
        }
    }

    private function verificarCsrf(): void
    {
        $token = $_POST['csrf_token'] ?? null;
        Csrf::verificar(\is_string($token) ? $token : null);
    }

    private function validarDatos(): ?array
    {
        $nombreInput = $_POST['nombre'] ?? null;
        $precioInput = $_POST['precio'] ?? null;
        $stockInput = $_POST['stock'] ?? null;
        if (!\is_string($nombreInput) || !\is_string($precioInput) || !\is_string($stockInput)) {
            $_SESSION['flash_error'] = 'Completa los datos del producto correctamente.';
            return null;
        }

        $nombre = trim($nombreInput);
        $longitudNombre = \function_exists('mb_strlen')
            ? \mb_strlen($nombre, 'UTF-8')
            : \strlen($nombre);
        $precio = filter_var($precioInput, FILTER_VALIDATE_FLOAT);
        $stock = filter_var($stockInput, FILTER_VALIDATE_INT);
        if ($nombre === '' || $longitudNombre > 120 || preg_match('/[\x00-\x1F\x7F]/', $nombre)
            || $precio === false || !\is_finite((float) $precio)
            || $precio <= 0 || $precio > self::PRECIO_MAXIMO
            || $stock === false || $stock < 0 || $stock > self::STOCK_MAXIMO
        ) {
            $_SESSION['flash_error'] = 'Usa un nombre de hasta 120 caracteres, precio mayor que cero y stock entre 0 y 1,000,000.';
            return null;
        }

        return [
            'nombre' => $nombre,
            'precio' => round((float) $precio, 2),
            'stock' => (int) $stock,
        ];
    }
}