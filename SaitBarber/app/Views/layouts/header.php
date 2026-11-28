<?php
use App\Core\Auth;

$isLogged = Auth::check();
$rol = Auth::rol();
$currentUrl = $_SERVER['REQUEST_URI'] ?? '/';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= htmlspecialchars($titulo ?? APP_NAME, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logoB.png">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body class="<?= $isLogged ? 'layout-dashboard' : 'layout-public' ?>">
<?php if ($isLogged): ?>
    <aside class="sidebar">
        <div class="sidebar-header">
            <img src="<?= APP_URL ?>/assets/img/logoB.png" alt="Sait Barber Estilo" class="logo">
            <span>Sait Barber Estilo</span>
        </div>

        <nav class="sidebar-nav">
            <a href="<?= APP_URL ?>/dashboard" class="<?= strpos($currentUrl, '/dashboard') !== false ? 'active' : '' ?>">
                🏠 Inicio
            </a>

            <?php if ($rol === 'admin'): ?>
                <a href="<?= APP_URL ?>/admin" class="<?= strpos($currentUrl, '/admin') !== false && strpos($currentUrl, '/admin/barberos') === false ? 'active' : '' ?>">
                    📊 Panel Global
                </a>
                <a href="<?= APP_URL ?>/admin/barberos" class="<?= strpos($currentUrl, '/admin/barberos') !== false ? 'active' : '' ?>">
                    👥 Barberos
                </a>
            <?php elseif ($rol === 'barbero'): ?>
                <a href="<?= APP_URL ?>/asistente" class="<?= strpos($currentUrl, '/asistente') !== false ? 'active' : '' ?>">
                    💬 Asistente
                </a>
                <a href="<?= APP_URL ?>/citas" class="<?= strpos($currentUrl, '/citas') !== false ? 'active' : '' ?>">
                    📅 Mis Citas
                </a>
                <a href="<?= APP_URL ?>/horario" class="<?= strpos($currentUrl, '/horario') !== false ? 'active' : '' ?>">
                    🕒 Mi horario
                </a>
                <a href="<?= APP_URL ?>/paquetes" class="<?= strpos($currentUrl, '/paquetes') !== false ? 'active' : '' ?>">
                    🎁 Paquetes
                </a>
                <a href="<?= APP_URL ?>/ventas/registrar" class="<?= strpos($currentUrl, '/ventas/registrar') !== false ? 'active' : '' ?>">
                    ✂️ Registrar Corte
                </a>
                <a href="<?= APP_URL ?>/ventas/productos" class="<?= strpos($currentUrl, '/ventas/productos') !== false ? 'active' : '' ?>">
                    🛍️ Venta de productos
                </a>
                <a href="<?= APP_URL ?>/ventas" class="<?= strpos($currentUrl, '/ventas') !== false && strpos($currentUrl, '/ventas/registrar') === false && strpos($currentUrl, '/ventas/productos') === false ? 'active' : '' ?>">
                    💰 Mis Ganancias
                </a>
                <a href="<?= APP_URL ?>/productos" class="<?= strpos($currentUrl, '/productos') !== false ? 'active' : '' ?>">
                    📦 Mis Productos
                </a>
                <a href="<?= APP_URL ?>/comentarios" class="<?= strpos($currentUrl, '/comentarios') !== false ? 'active' : '' ?>">
                    ⭐ Mis reseñas
                </a>
            <?php elseif ($rol === 'cliente'): ?>
                <a href="<?= APP_URL ?>/agendar" class="<?= strpos($currentUrl, '/agendar') !== false ? 'active' : '' ?>">
                    📅 Agendar Cita
                </a>
                <a href="<?= APP_URL ?>/mis-citas" class="<?= strpos($currentUrl, '/mis-citas') !== false ? 'active' : '' ?>">
                    📋 Mis Citas
                </a>
                <a href="<?= APP_URL ?>/comentarios" class="<?= strpos($currentUrl, '/comentarios') !== false ? 'active' : '' ?>">
                    ⭐ Reseñas
                </a>
            <?php endif; ?>
            <a href="<?= APP_URL ?>/buscar" class="<?= strpos($currentUrl, '/buscar') !== false ? 'active' : '' ?>">
                🔎 Buscar citas
            </a>
            <?php if (in_array($rol, ['admin', 'barbero'], true)): ?>
                <a href="<?= APP_URL ?>/reportes/ganancias" class="<?= strpos($currentUrl, '/reportes') !== false ? 'active' : '' ?>">
                    📈 Reporte de ganancias
                </a>
            <?php endif; ?>
            <a href="<?= APP_URL ?>/cuenta" class="<?= strpos($currentUrl, '/cuenta') !== false ? 'active' : '' ?>">
                ⚙️ Mi cuenta
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="user-info">
                <small>Conectado como</small>
                <strong><?= htmlspecialchars($_SESSION['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
            <a href="<?= APP_URL ?>/logout" class="btn-logout">Cerrar sesión</a>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <h2><?= htmlspecialchars($titulo ?? 'Panel', ENT_QUOTES, 'UTF-8') ?></h2>
        </header>
        <div class="content-wrapper">
<?php else: ?>
    <header class="topbar public-topbar">
        <a class="brand" href="<?= APP_URL ?>/">
            <img src="<?= APP_URL ?>/assets/img/logoB.png" alt="Sait Barber Estilo" class="logo">
            <span>Sait Barber Estilo</span>
        </a>
        <nav class="nav">
            <a href="<?= APP_URL ?>/">Inicio</a>
        </nav>
    </header>
    <main class="container public-container">
<?php endif; ?>