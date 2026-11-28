<?php
declare(strict_types=1);

use App\Controllers\HomeController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\CitaController;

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

// Citas (solo barberos)
$router->get('/citas', [CitaController::class, 'index']);
$router->post('/citas/estado', [CitaController::class, 'cambiarEstado']);
$router->get('/citas/reprogramar/{id}', [CitaController::class, 'showReprogramar']);
$router->post('/citas/reprogramar', [CitaController::class, 'reprogramar']);

