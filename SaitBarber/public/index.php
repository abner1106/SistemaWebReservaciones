<?php
declare(strict_types=1);

// ---------- 0. Rutas base ----------
define('BASE_PATH', dirname(__DIR__));           // SaitBarber/
define('APP_PATH', BASE_PATH . '/app');
define('VIEW_PATH', APP_PATH . '/Views');

// ---------- 1. Autoloader simple (PSR-4 sin Composer) ----------
spl_autoload_register(function (string $clase): void {
    // App\Core\Router  →  app/Core/Router.php
    $prefijo = 'App\\';
    if (strncmp($clase, $prefijo, strlen($prefijo)) !== 0) {
        return;
    }
    $relativa = substr($clase, strlen($prefijo));         // Core\Router
    $archivo = APP_PATH . '/' . str_replace('\\', '/', $relativa) . '.php';
    if (is_file($archivo)) {
        require_once $archivo;
    }
});

// ---------- 2. Configuración y entorno ----------
require_once BASE_PATH . '/config/app.php';

// ---------- 3. Sesión segura ----------
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (APP_ENV === 'production'),
    ]);
    session_start();
}

// ---------- 4. Cargar rutas y despachar ----------
use App\Core\Router;

$router = new Router();
require_once BASE_PATH . '/config/routes.php';   // $router ya existe aquí dentro
$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);