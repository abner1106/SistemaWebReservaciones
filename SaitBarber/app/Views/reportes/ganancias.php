<section class="panel report-page">
    <div class="report-controls">
        <form method="GET" action="<?= APP_URL ?>/reportes/ganancias" class="report-filter">
            <label>Desde
                <input type="date" name="desde" value="<?= htmlspecialchars($desde, ENT_QUOTES, 'UTF-8') ?>" required>
            </label>
            <label>Hasta
                <input type="date" name="hasta" value="<?= htmlspecialchars($hasta, ENT_QUOTES, 'UTF-8') ?>" required>
            </label>
            <?php if ($esAdmin): ?>
                <label>Barbero
                    <select name="barbero_id">
                        <option value="">Todos los barberos</option>
                        <?php foreach ($barberos as $barbero): ?>
                            <option value="<?= (int) $barbero['id'] ?>" <?= $barberoId === (int) $barbero['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string) $barbero['nombre_completo'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endif; ?>
            <button type="submit" class="btn btn-secondary">Aplicar período</button>
        </form>
        <button type="button" class="btn btn-primary" data-print-report>Imprimir / Guardar como PDF</button>
    </div>

    <?php if ($errores !== []): ?>
        <div class="alert alert-error" role="alert">
            <?php foreach ($errores as $error): ?>
                <p><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <header class="report-heading">
        <p class="report-eyebrow">SAIT BARBER ESTILO</p>
        <h1>Reporte de ingresos</h1>
        <p>Período: <?= htmlspecialchars($desde, ENT_QUOTES, 'UTF-8') ?> al <?= htmlspecialchars($hasta, ENT_QUOTES, 'UTF-8') ?></p>
        <p>Barbero: <?= htmlspecialchars($barberoNombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <p class="report-note">Importes registrados por ventas; no representan utilidad neta.</p>
    </header>

    <div class="report-summary">
        <article><span>Ventas</span><strong><?= (int) $totales['ventas'] ?></strong></article>
        <article><span>Servicios</span><strong>$<?= number_format($totales['servicios'], 2) ?></strong></article>
        <article><span>Productos</span><strong>$<?= number_format($totales['productos'], 2) ?></strong></article>
        <article><span>Total</span><strong>$<?= number_format($totales['general'], 2) ?></strong></article>
    </div>

    <div class="table-wrapper">
        <table class="table report-table">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Ventas</th>
                    <th>Servicios</th>
                    <th>Productos</th>
                    <th>Total del día</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($dias === []): ?>
                    <tr><td colspan="5" class="search-empty">No hay ventas registradas en este período.</td></tr>
                <?php else: ?>
                    <?php foreach ($dias as $dia): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $dia['fecha'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int) $dia['cantidad_ventas'] ?></td>
                            <td>$<?= number_format((float) $dia['total_servicios'], 2) ?></td>
                            <td>$<?= number_format((float) $dia['total_productos'], 2) ?></td>
                            <td>$<?= number_format((float) $dia['total_dia'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
