<div class="auth-card" style="max-width: 600px; text-align: left;">
    <h2>Panel de Barbero</h2>
    <p>Hola, <strong><?= htmlspecialchars($_SESSION['nombre']) ?></strong>.</p>

    <?php if (!empty($_SESSION['debe_cambiar_password'])): ?>
        <div class="alert alert-error mt-3">⚠️ Debes cambiar tu contraseña inicial.</div>
    <?php endif; ?>

    <div class="acciones" style="justify-content: flex-start; margin-top: 20px;">
        <a href="<?= APP_URL ?>/citas" class="btn btn-primary">📅 Ver Mis Citas</a>
        <a href="<?= APP_URL ?>/logout" class="btn btn-secondary">Cerrar Sesión</a>
    </div>
</div>