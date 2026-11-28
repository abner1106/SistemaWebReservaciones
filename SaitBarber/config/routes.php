<?php
declare(strict_types=1);

use App\Controllers\HomeController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\CitaController;
use App\Controllers\VentaController;
use App\Controllers\ProductoController;
use App\Controllers\AdminController;
use App\Controllers\CuentaController;
use App\Controllers\ComentarioController;
use App\Controllers\ReservacionController;
use App\Controllers\HorarioController;
use App\Controllers\PaqueteController;
use App\Controllers\AsistenteBarberoController;
use App\Controllers\ArchivoController;
use App\Controllers\BusquedaController;
use App\Controllers\ReporteController;

/** @var \App\Core\Router $router */

$router->get('/', [HomeController::class, 'welcome']);
$router->get('/welcome', [HomeController::class, 'welcome']);

// Auth
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/logout', [AuthController::class, 'logout']);

// Dashboard
$router->get('/dashboard', [DashboardController::class, 'index']);

// Reservaciones de clientes
$router->get('/agendar', [ReservacionController::class, 'agendar']);
$router->post('/agendar', [ReservacionController::class, 'guardar']);
$router->post('/agendar/verificar-disponibilidad', [ReservacionController::class, 'verificarDisponibilidad']);
$router->get('/mis-citas', [ReservacionController::class, 'misCitas']);
$router->post('/mis-citas/cancelar', [ReservacionController::class, 'cancelar']);
$router->post('/mis-citas/eliminar', [ReservacionController::class, 'eliminar']);
$router->get('/agendar/disponibilidad', [ReservacionController::class, 'disponibilidad']);

// Citas (solo barberos)
$router->get('/citas', [CitaController::class, 'index']);
$router->post('/citas/estado', [CitaController::class, 'cambiarEstado']);
$router->get('/citas/reprogramar/{id}', [CitaController::class, 'showReprogramar']);
$router->post('/citas/reprogramar', [CitaController::class, 'reprogramar']);

// Asistente local para barberos
$router->get('/asistente', [AsistenteBarberoController::class, 'index']);
$router->post('/asistente/preguntar', [AsistenteBarberoController::class, 'preguntar']);

// Paquetes compartidos entre barberos
$router->get('/paquetes', [PaqueteController::class, 'index']);
$router->post('/paquetes/crear', [PaqueteController::class, 'crear']);

// Horarios de atención (barberos)
$router->get('/horario', [HorarioController::class, 'index']);
$router->post('/horario/semanal', [HorarioController::class, 'guardarSemanal']);
$router->post('/horario/excepcion', [HorarioController::class, 'guardarExcepcion']);
$router->post('/horario/excepcion/eliminar', [HorarioController::class, 'eliminarExcepcion']);

// Ventas y productos (solo barberos)
$router->get('/ventas', [VentaController::class, 'index']);
$router->get('/ventas/registrar', [VentaController::class, 'registrar']);
$router->get('/ventas/productos', [VentaController::class, 'registrarProductos']);
$router->post('/ventas/guardar', [VentaController::class, 'guardar']);
$router->get('/productos', [ProductoController::class, 'index']);
$router->post('/productos/guardar', [ProductoController::class, 'guardar']);
$router->post('/productos/actualizar', [ProductoController::class, 'actualizar']);
$router->post('/productos/eliminar', [ProductoController::class, 'eliminar']);
$router->post('/productos/activar', [ProductoController::class, 'activar']);

// Administración
$router->get('/admin', [AdminController::class, 'index']);
$router->get('/admin/barberos', [AdminController::class, 'barberos']);
$router->post('/admin/barberos/guardar', [AdminController::class, 'guardarBarbero']);
$router->post('/admin/barberos/actualizar', [AdminController::class, 'actualizarBarbero']);
$router->post('/admin/barberos/eliminar', [AdminController::class, 'eliminarBarbero']);
$router->post('/admin/barberos/estado', [AdminController::class, 'cambiarEstadoBarbero']);

// Cuenta personal (cualquier usuario autenticado)
$router->get('/cuenta', [CuentaController::class, 'index']);
$router->post('/cuenta/actualizar', [CuentaController::class, 'actualizar']);

// Reseñas de clientes y barberos
$router->get('/comentarios', [ComentarioController::class, 'index']);
$router->post('/comentarios/guardar', [ComentarioController::class, 'guardar']);

// Búsqueda, documentos y reportes
$router->get('/buscar', [BusquedaController::class, 'index']);
$router->get('/archivos', [ArchivoController::class, 'index']);
$router->post('/archivos/subir', [ArchivoController::class, 'subir']);
$router->get('/archivos/ver/{id}', [ArchivoController::class, 'ver']);
$router->get('/archivos/descargar/{id}', [ArchivoController::class, 'descargar']);
$router->get('/reportes/ganancias', [ReporteController::class, 'ganancias']);

