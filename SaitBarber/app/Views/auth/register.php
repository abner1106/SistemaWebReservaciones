<div class="auth-card">
    <h2>Crear Cuenta (Cliente)</h2>
    <p class="muted">Regístrate para agendar tu cita.</p>

    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($_SESSION['flash_error']) ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <form method="POST" action="<?= APP_URL ?>/register">
        <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">

        <label>Nombre completo
            <input type="text" name="nombre" required autofocus>
        </label>

        <label>Teléfono (será tu usuario)
            <input type="tel" name="telefono" required>
        </label>

        <label>Contraseña (mín. 6 caracteres)
            <input type="password" name="password" required>
        </label>

        <button type="submit" class="btn btn-primary w-100">Registrarme</button>
    </form>
    <p class="text-center mt-3"><a href="<?= APP_URL ?>/login">Ya tengo cuenta, iniciar sesión</a></p>
</div>