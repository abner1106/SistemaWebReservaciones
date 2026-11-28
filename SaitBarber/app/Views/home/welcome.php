<?php
/** @var string $appName */
?>
<section class="hero">
    <img src="<?= APP_URL ?>/assets/img/logoB.png" alt="<?= htmlspecialchars($appName) ?>" class="hero-logo">
    <h1><?= htmlspecialchars($appName) ?></h1>
    <p class="lead">Sistema de reservaciones para barbería.</p>

    <div class="acciones">
        <a class="btn btn-primary" href="<?= APP_URL ?>/login">Iniciar sesión</a>
        <a class="btn btn-secondary" href="<?= APP_URL ?>/register">Crear cuenta</a>
    </div>
</section>