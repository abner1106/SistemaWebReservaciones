<section class="panel account-panel">
    <h3>Mi cuenta</h3>
    <p class="muted">Puedes cambiar tu nombre de usuario, tu contraseña o ambos. Confirma los cambios con tu contraseña actual.</p>

    <?php if (!empty($_SESSION['debe_cambiar_password'])): ?>
        <div class="alert alert-error">Debes establecer una contraseña nueva para continuar.</div>
    <?php endif; ?>

    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <form method="POST" action="<?= APP_URL ?>/cuenta/actualizar" class="account-form">
        <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">

        <label>Nombre de usuario
            <input
                type="text"
                name="username"
                value="<?= htmlspecialchars((string) $usuario['username'], ENT_QUOTES, 'UTF-8') ?>"
                minlength="3"
                maxlength="50"
                pattern="[A-Za-z0-9._-]+"
                autocomplete="username"
                required
            >
        </label>

        <label>Contraseña actual
            <input type="password" name="password_actual" autocomplete="current-password" required>
        </label>

        <div class="account-password-fields">
            <label>Nueva contraseña
                <input
                    type="password"
                    name="password_nueva"
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    <?= (int) $usuario['debe_cambiar_password'] === 1 ? 'required' : '' ?>
                >
            </label>
            <label>Confirmar nueva contraseña
                <input
                    type="password"
                    name="confirmacion"
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    <?= (int) $usuario['debe_cambiar_password'] === 1 ? 'required' : '' ?>
                >
            </label>
        </div>
        <small class="muted account-password-help">Deja ambos campos de contraseña nueva vacíos si solo quieres cambiar tu usuario.</small>

        <button type="submit" class="btn btn-primary">Guardar cambios</button>
    </form>
</section>
