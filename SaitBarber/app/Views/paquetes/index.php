<section class="panel">
    <h3>Crear un paquete para la barbería</h3>
    <p>Los paquetes son compartidos: cualquier barbero puede crearlos y ambos podrán verlos y ofrecerlos a sus clientes.</p>

    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <form method="POST" action="<?= APP_URL ?>/paquetes/crear" class="package-form">
        <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">

        <label>Nombre del paquete
            <input type="text" name="nombre" maxlength="100" required placeholder="Ej. Corte + barba">
        </label>

        <label>Descripción (opcional)
            <textarea name="descripcion" rows="3" maxlength="1500" placeholder="Describe qué incluye el paquete"></textarea>
        </label>

        <div class="sale-fields">
            <label>Precio ($)
                <input type="number" name="precio" min="0.01" max="99999999.99" step="0.01" required>
            </label>
            <label>Duración aproximada (minutos)
                <input type="number" name="duracion_min" min="1" max="600" step="1" value="60" required>
            </label>
        </div>

        <button type="submit" class="btn btn-primary">Crear paquete compartido</button>
    </form>
</section>

<section class="panel">
    <h3>Paquetes disponibles para ambos barberos</h3>
    <?php if (empty($paquetes)): ?>
        <p class="muted">Todavía no hay paquetes activos. Cuando un barbero cree uno, aparecerá aquí y también en las opciones para agendar citas.</p>
    <?php else: ?>
        <div class="package-grid">
            <?php foreach ($paquetes as $paquete): ?>
                <article class="package-card">
                    <header>
                        <h4><?= htmlspecialchars((string) $paquete['nombre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h4>
                        <strong>$<?= number_format((float) $paquete['precio'], 2) ?></strong>
                    </header>
                    <?php if (!empty($paquete['descripcion'])): ?>
                        <p><?= nl2br(htmlspecialchars((string) $paquete['descripcion'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?></p>
                    <?php endif; ?>
                    <span class="badge badge-ok"><?= (int) $paquete['duracion_min'] ?> min aprox.</span>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
