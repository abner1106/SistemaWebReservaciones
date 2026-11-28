<section class="panel" style="background: linear-gradient(135deg, rgba(101, 223, 206, 0.1), rgba(20, 30, 44, 1));">
    <h2 style="margin-top: 0; font-size: 32px;">
        ¡Hola de nuevo, <?= htmlspecialchars($_SESSION['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>!
    </h2>
    <p class="lead" style="margin-bottom: 0;">Bienvenido a tu centro de operaciones. ¿Qué haremos hoy?</p>

    <?php if (!empty($_SESSION['debe_cambiar_password'])): ?>
        <div class="alert alert-error mt-3">Debes cambiar tu contraseña inicial.</div>
    <?php endif; ?>
</section>

<nav class="quick-grid" aria-label="Acciones del barbero">
    <a href="<?= APP_URL ?>/asistente" class="quick-card">
        <span class="icon" aria-hidden="true">💬</span>
        <span>Preguntar al asistente</span>
    </a>
    <a href="<?= APP_URL ?>/citas" class="quick-card">
        <span class="icon" aria-hidden="true">📅</span>
        <span>Ver mis citas</span>
    </a>
    <a href="<?= APP_URL ?>/horario" class="quick-card">
        <span class="icon" aria-hidden="true">🕒</span>
        <span>Configurar horario</span>
    </a>
    <a href="<?= APP_URL ?>/paquetes" class="quick-card">
        <span class="icon" aria-hidden="true">🎁</span>
        <span>Crear y ver paquetes</span>
    </a>
    <a href="<?= APP_URL ?>/ventas/registrar" class="quick-card">
        <span class="icon" aria-hidden="true">✂️</span>
        <span>Registrar cobro</span>
    </a>
    <a href="<?= APP_URL ?>/ventas" class="quick-card">
        <span class="icon" aria-hidden="true">💰</span>
        <span>Mis ganancias</span>
    </a>
    <a href="<?= APP_URL ?>/productos" class="quick-card">
        <span class="icon" aria-hidden="true">📦</span>
        <span>Mis productos</span>
    </a>
</nav>