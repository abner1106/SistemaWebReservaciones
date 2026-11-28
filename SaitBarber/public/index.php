<div class="auth-card" style="max-width: 900px;">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h2>Mis Citas</h2>
        <a href="<?= APP_URL ?>/dashboard" class="btn btn-secondary" style="padding: 6px 12px; font-size: 14px;">Volver</a>
    </div>

    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash_success']) ?></div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($_SESSION['flash_error']) ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <table class="table mt-3">
        <thead>
            <tr>
                <th>Fecha / Hora</th>
                <th>Cliente</th>
                <th>Servicio</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($citas)): ?>
                <tr><td colspan="5" style="text-align:center;">No tienes citas registradas.</td></tr>
            <?php endif; ?>
            
            <?php foreach ($citas as $c): ?>
            <tr>
                <td>
                    <strong><?= date('d/m/Y', strtotime($c['fecha'])) ?></strong><br>
                    <small class="muted"><?= substr($c['hora_inicio'], 0, 5) ?> - <?= substr($c['hora_fin'], 0, 5) ?></small>
                </td>
                <td><?= htmlspecialchars($c['cliente']) ?></td>
                <td><?= htmlspecialchars($c['servicio'] ?? 'N/A') ?></td>
                <td>
                    <span class="badge badge-<?= $c['estado'] === 'pendiente' ? 'warning' : ($c['estado'] === 'confirmada' ? 'ok' : 'error') ?>">
                        <?= ucfirst($c['estado']) ?>
                    </span>
                </td>
                <td>
                    <?php if ($c['estado'] === 'pendiente'): ?>
                        <form method="POST" action="<?= APP_URL ?>/citas/estado" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">
                            <input type="hidden" name="cita_id" value="<?= $c['id'] ?>">
                            <input type="hidden" name="estado" value="confirmada">
                            <button type="submit" class="btn btn-primary" style="padding:4px 8px; font-size:12px;">Aceptar</button>
                        </form>
                        <form method="POST" action="<?= APP_URL ?>/citas/estado" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">
                            <input type="hidden" name="cita_id" value="<?= $c['id'] ?>">
                            <input type="hidden" name="estado" value="rechazada">
                            <button type="submit" class="btn btn-secondary" style="padding:4px 8px; font-size:12px; color: #ff7a7a;">Rechazar</button>
                        </form>
                    <?php endif; ?>
                    
                    <a href="<?= APP_URL ?>/citas/reprogramar/<?= $c['id'] ?>" class="btn btn-secondary" style="padding:4px 8px; font-size:12px;">Mover</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>