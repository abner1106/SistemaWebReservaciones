<section class="panel">
    <h3>Gestión de Barberos</h3>

    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <form method="POST" action="<?= APP_URL ?>/admin/barberos/guardar" class="inline-filter admin-barber-form">
        <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">
        <label>
            Nombre completo
            <input type="text" name="nombre" maxlength="100" autocomplete="name" required>
        </label>
        <label>
            Especialidad
            <input type="text" name="especialidad" maxlength="100" placeholder="Ej. Cortes clásicos y fades">
        </label>
        <label>
            Usuario
            <input type="text" name="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]+" autocomplete="username" required>
        </label>
        <label>
            Contraseña inicial
            <input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
        </label>
        <button type="submit" class="btn btn-primary">Agregar barbero</button>
        <small class="muted admin-password-note">El barbero deberá cambiar su contraseña al iniciar sesión.</small>
    </form>

    <div style="overflow-x: auto;">
        <table class="table">
            <thead>
                <tr>
                    <th>Usuario</th>
                    <th>Nombre</th>
                    <th>Especialidad</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($barberos)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center;">Todavía no hay barberos registrados.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($barberos as $barbero): ?>
                        <?php $activo = (int) $barbero['activo'] === 1 && (int) $barbero['barbero_activo'] === 1; ?>
                        <tr>
                            <td><strong><?= htmlspecialchars((string) $barbero['username'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td><?= htmlspecialchars((string) $barbero['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($barbero['especialidad'] ?? 'Sin especificar'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <span class="badge badge-<?= $activo ? 'ok' : 'error' ?>">
                                    <?= $activo ? 'Activo' : 'Inactivo' ?>
                                </span>
                            </td>
                            <td>
                                <div class="barber-actions">
                                    <details class="barber-edit">
                                        <summary class="btn btn-secondary">Editar</summary>
                                        <form method="POST" action="<?= APP_URL ?>/admin/barberos/actualizar" class="barber-edit__form">
                                            <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">
                                            <input type="hidden" name="barbero_id" value="<?= (int) $barbero['barbero_id'] ?>">
                                            <label>Nombre completo
                                                <input type="text" name="nombre" maxlength="100" value="<?= htmlspecialchars((string) $barbero['nombre_completo'], ENT_QUOTES, 'UTF-8') ?>" required>
                                            </label>
                                            <label>Usuario
                                                <input type="text" name="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]+" value="<?= htmlspecialchars((string) $barbero['username'], ENT_QUOTES, 'UTF-8') ?>" required>
                                            </label>
                                            <label>Especialidad
                                                <input type="text" name="especialidad" maxlength="100" value="<?= htmlspecialchars((string) ($barbero['especialidad'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                            </label>
                                            <button type="submit" class="btn btn-primary">Guardar cambios</button>
                                        </form>
                                    </details>
                                    <form
                                        method="POST"
                                        action="<?= APP_URL ?>/admin/barberos/estado"
                                        class="barber-delete-form"
                                        <?= $activo ? 'onsubmit="return confirm(\'Se desactivará el acceso y se conservarán las citas y ventas. ¿Continuar?\');"' : '' ?>
                                    >
                                        <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">
                                        <input type="hidden" name="barbero_id" value="<?= (int) $barbero['barbero_id'] ?>">
                                        <input type="hidden" name="accion" value="<?= $activo ? 'desactivar' : 'activar' ?>">
                                        <button type="submit" class="<?= $activo ? 'admin-delete-button' : 'btn btn-secondary' ?>">
                                            <?= $activo ? 'Desactivar' : 'Activar' ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
