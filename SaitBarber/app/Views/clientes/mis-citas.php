<section class="panel">
    <h3>Listado de citas</h3>

    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th>Fecha / hora</th>
                    <th>Barbero</th>
                    <th>Servicio</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($citas)): ?>
                    <tr>
                        <td colspan="5" style="text-align:center;">No tienes citas registradas.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($citas as $cita): ?>
                        <?php
                        $estado = (string) ($cita['estado'] ?? '');
                        $badge = match ($estado) {
                            'pendiente' => 'warning',
                            'confirmada', 'completada' => 'ok',
                            default => 'error',
                        };
                        ?>
                        <tr>
                            <td>
                                <strong><?= date('d/m/Y', strtotime((string) $cita['fecha'])) ?></strong><br>
                                <small class="muted">
                                    <?= htmlspecialchars(substr((string) $cita['hora_inicio'], 0, 5), ENT_QUOTES, 'UTF-8') ?>
                                    -
                                    <?= htmlspecialchars(substr((string) $cita['hora_fin'], 0, 5), ENT_QUOTES, 'UTF-8') ?>
                                </small>
                            </td>
                            <td><?= htmlspecialchars((string) $cita['barbero'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($cita['servicio'] ?? 'N/A'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td>
                                <span class="badge badge-<?= $badge ?>">
                                    <?= htmlspecialchars(ucfirst($estado), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </span>
                            </td>
                            <td>
                                <?php if (in_array($estado, ['pendiente', 'confirmada'], true)): ?>
                                    <form method="POST" action="<?= APP_URL ?>/mis-citas/cancelar" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">
                                        <input type="hidden" name="cita_id" value="<?= (int) $cita['id'] ?>">
                                        <button type="submit" class="btn btn-secondary" style="padding:4px 8px;font-size:12px;">
                                            Cancelar
                                        </button>
                                    </form>
                                    <form method="POST" action="<?= APP_URL ?>/mis-citas/eliminar" style="display:inline;" data-confirm="¿Eliminar definitivamente esta cita? Esta acción no se puede deshacer.">
                                        <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">
                                        <input type="hidden" name="cita_id" value="<?= (int) $cita['id'] ?>">
                                        <button type="submit" class="btn btn-secondary" style="padding:4px 8px;font-size:12px;">
                                            Eliminar
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <a href="<?= APP_URL ?>/agendar" class="btn btn-primary mt-3">Agendar otra cita</a>
</section>
