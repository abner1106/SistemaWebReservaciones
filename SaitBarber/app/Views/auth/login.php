<div class="auth-card">
    <h2>Iniciar Sesión</h2>
    <p class="muted">Ingresa con tu nombre (barbero) o teléfono (cliente).</p>

    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($_SESSION['flash_error']) ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <form method="POST" action="<?= APP_URL ?>/login">
        <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">
        
        <label>Usuario / Teléfono
            <input type="text" name="username" required autofocus>
        </label>
        
        <label>Contraseña
            <input type="password" name="password" required>
        </label>

        <button type="submit" class="btn btn-primary w-100">Entrar</button>
    </form>
    <p class="text-center mt-3"><a href="<?= APP_URL ?>/register">¿No tienes cuenta? Regístrate</a></p>
</div>