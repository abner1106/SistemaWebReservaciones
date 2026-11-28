<div class="auth-card">
    <h2>Mover cita</h2>
    <p class="muted">El sistema no te dejará guardar si se empalma con otra cita.</p>

    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <form method="POST" action="<?= APP_URL ?>/citas/reprogramar">
        <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">
        <input type="hidden" name="cita_id" value="<?= (int) $cita_id ?>">

        <label>Nueva fecha
            <input type="date" name="fecha" required min="<?= date('Y-m-d') ?>">
        </label>

        <label>Hora de inicio
            <input type="time" name="hora_inicio" required>
        </label>

        <label>Hora de fin (aprox.)
            <input type="time" name="hora_fin" required>
        </label>

        <button type="submit" class="btn btn-primary w-100">Guardar nueva fecha</button>
        <a href="<?= APP_URL ?>/citas" class="btn btn-secondary w-100 mt-3" style="text-align:center;">Cancelar</a>
    </form>
</div>
