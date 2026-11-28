<?php
/** @var string $estadoBd */
/** @var string $appName */
?>
<section class="hero">
    <img src="<?= APP_URL ?>/assets/img/logoB.png" alt="<?= htmlspecialchars($appName) ?>" class="hero-logo">
    <h1><?= htmlspecialchars($appName) ?></h1>
    <p class="lead">Sistema de reservaciones para barbería.</p>

    <?php if ($estadoBd === 'ok'): ?>
        <p class="badge badge-ok">✅ Conexión a MariaDB correcta</p>
    <?php else: ?>
        <p class="badge badge-error">⚠️ No se pudo conectar a la base de datos</p>
    <?php endif; ?>

    <div class="acciones">
        <a class="btn btn-primary" href="<?= APP_URL ?>/login">Iniciar sesión</a>
        <a class="btn btn-secondary" href="<?= APP_URL ?>/register">Crear cuenta</a>
    </div>
</section>