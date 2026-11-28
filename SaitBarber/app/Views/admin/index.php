<section class="panel" style="background: linear-gradient(135deg, rgba(233, 191, 130, 0.1), rgba(20, 30, 44, 1));">
    <h2 style="margin-top: 0; font-size: 32px;">Panel de Dueño</h2>
    <p class="lead" style="margin-bottom: 0;">Control general de SaitBarber.</p>
</section>

<section class="quick-grid admin-metrics" aria-label="Resumen del negocio">
    <article class="quick-card">
        <span class="icon" aria-hidden="true">💰</span>
        <span>Ingresos totales</span>
        <strong>$<?= number_format((float) ($ingresos['total_general'] ?? 0), 2) ?></strong>
    </article>
    <article class="quick-card">
        <span class="icon" aria-hidden="true">✂️</span>
        <span>Ingresos por cortes</span>
        <strong>$<?= number_format((float) ($ingresos['total_servicios'] ?? 0), 2) ?></strong>
    </article>
    <article class="quick-card">
        <span class="icon" aria-hidden="true">📦</span>
        <span>Ingresos por productos</span>
        <strong>$<?= number_format((float) ($ingresos['total_productos'] ?? 0), 2) ?></strong>
    </article>
    <article class="quick-card">
        <span class="icon" aria-hidden="true">📅</span>
        <span>Citas totales</span>
        <strong><?= (int) $totalCitas ?></strong>
    </article>
    <article class="quick-card">
        <span class="icon" aria-hidden="true">👥</span>
        <span>Barberos registrados</span>
        <strong><?= (int) $totalBarberos ?></strong>
    </article>
</section>

<nav class="quick-grid" aria-label="Administración">
    <a href="<?= APP_URL ?>/admin/barberos" class="quick-card admin-action">
        <span class="icon" aria-hidden="true">👥</span>
        <span>Gestionar barberos</span>
    </a>
</nav>
