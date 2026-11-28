<section class="panel">
    <?php
    $periodos = [
        'hoy' => 'Hoy',
        'semana' => 'Semana',
        'quincena' => 'Quincena',
        'mes' => 'Mes'
    ];
    $metodosPago = [
        'efectivo' => 'Efectivo',
        'tarjeta' => 'Tarjeta',
        'transferencia' => 'Transferencia'
    ];
    ?>

    <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
        <h3>Resumen de ingresos</h3>
        <a href="<?= APP_URL ?>/ventas/registrar" class="btn btn-primary" style="padding: 8px 16px; font-size: 14px;">+ Registrar cobro</a>
    </div>

    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <nav class="sales-period-filter" aria-label="Filtrar ganancias por periodo">
        <?php foreach ($periodos as $valor => $etiqueta): ?>
            <a
                href="<?= APP_URL ?>/ventas?periodo=<?= $valor ?>"
                class="<?= $periodo === $valor ? 'is-active' : '' ?>"
                <?= $periodo === $valor ? 'aria-current="true"' : '' ?>
            ><?= $etiqueta ?></a>
        <?php endforeach; ?>
    </nav>

    <form method="GET" class="inline-filter">
        <input type="hidden" name="periodo" value="personalizado">
        <label style="margin: 0;">Desde
            <input type="date" name="desde" value="<?= htmlspecialchars((string) $desde, ENT_QUOTES, 'UTF-8') ?>">
        </label>
        <label style="margin: 0;">Hasta
            <input type="date" name="hasta" value="<?= htmlspecialchars((string) $hasta, ENT_QUOTES, 'UTF-8') ?>">
        </label>
        <button type="submit" class="btn btn-secondary">Aplicar fechas</button>
    </form>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 15px; margin-bottom: 30px;">
        <div class="card" style="background: rgba(101, 223, 206, 0.1); text-align: center; padding: 20px;">
            <small class="muted">Servicios</small>
            <h3 style="font-size: 28px; margin: 10px 0 0;">$<?= number_format((float) ($ingresos['total_servicios'] ?? 0), 2) ?></h3>
        </div>
        <div class="card" style="background: rgba(233, 191, 130, 0.1); text-align: center; padding: 20px;">
            <small class="muted">Productos</small>
            <h3 style="font-size: 28px; margin: 10px 0 0;">$<?= number_format((float) ($ingresos['total_productos'] ?? 0), 2) ?></h3>
        </div>
        <div class="card" style="background: rgba(255, 255, 255, 0.05); text-align: center; padding: 20px; border: 1px solid var(--accent);">
            <small class="muted">Total</small>
            <h3 style="font-size: 28px; margin: 10px 0 0; color: var(--accent);">$<?= number_format((float) ($ingresos['total_general'] ?? 0), 2) ?></h3>
        </div>
    </div>

    <h3>Últimas 20 ventas</h3>
    <div style="overflow-x: auto;">
        <table class="table">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Tipo</th>
                    <th>Productos</th>
                    <th>Cliente (opcional)</th>
                    <th>Pago</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($historial)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">No hay ventas registradas en este periodo.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($historial as $venta): ?>
                        <tr>
                            <td><?= date('d/m/Y H:i', strtotime($venta['fecha_hora'])) ?></td>
                            <td><?= htmlspecialchars(ucfirst((string) $venta['tipo']), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if (empty($venta['productos'])): ?>
                                    <span class="muted">—</span>
                                <?php else: ?>
                                    <ul class="sale-history-products">
                                        <?php foreach ($venta['productos'] as $producto): ?>
                                            <li>
                                                <?= (int) $producto['cantidad'] ?> ×
                                                <?= htmlspecialchars((string) $producto['descripcion'], ENT_QUOTES, 'UTF-8') ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars((string) ($venta['cliente_nombre'] ?? 'Público General'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($metodosPago[$venta['metodo_pago'] ?? 'efectivo'] ?? 'Efectivo', ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="color: var(--accent); font-weight: bold;">$<?= number_format((float) $venta['total'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
