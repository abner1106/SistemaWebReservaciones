<div class="auth-card" style="text-align:center;">
    <h2>Bienvenido, <?= htmlspecialchars($_SESSION['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?></h2>
    <p>Has iniciado sesión como <strong><?= htmlspecialchars($_SESSION['rol'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>.</p>

    <?php if (!empty($_SESSION['debe_cambiar_password'])): ?>
        <div class="alert alert-error mt-3">Debes cambiar tu contraseña inicial.</div>
    <?php endif; ?>

    <a href="<?= APP_URL ?>/logout" class="btn btn-secondary mt-3">Cerrar sesión</a>
</div>
