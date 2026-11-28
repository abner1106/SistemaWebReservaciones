<section class="panel">
    <h3>Documentos y comprobantes</h3>

    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <form method="POST" action="<?= APP_URL ?>/archivos/subir" enctype="multipart/form-data" class="file-upload-form">
        <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">
        <label>Selecciona un PDF, JPG o PNG (máximo 5 MB)
            <input type="file" name="archivo" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
        </label>
        <button type="submit" class="btn btn-primary">Subir archivo</button>
    </form>

    <h3>Archivos disponibles</h3>
    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <?php if ($esAdmin): ?><th>Propietario</th><?php endif; ?>
                    <th>Tipo</th>
                    <th>Tamaño</th>
                    <th>Fecha</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($archivos === []): ?>
                    <tr><td colspan="<?= $esAdmin ? 6 : 5 ?>" class="search-empty">No hay archivos registrados.</td></tr>
                <?php else: ?>
                    <?php foreach ($archivos as $archivo): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $archivo['nombre_original'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <?php if ($esAdmin): ?>
                                <td><?= htmlspecialchars((string) $archivo['propietario'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <?php endif; ?>
                            <td><?= htmlspecialchars((string) $archivo['tipo_mime'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= number_format((int) $archivo['tamano_bytes'] / 1024, 1) ?> KB</td>
                            <td><?= htmlspecialchars((string) $archivo['creado_en'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="file-actions">
                                <a class="btn btn-secondary" href="<?= APP_URL ?>/archivos/ver/<?= (int) $archivo['id'] ?>" target="_blank" rel="noopener">Ver</a>
                                <a class="btn btn-primary" href="<?= APP_URL ?>/archivos/descargar/<?= (int) $archivo['id'] ?>">Descargar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
