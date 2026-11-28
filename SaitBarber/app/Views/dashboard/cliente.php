<section class="client-welcome">
    <div>
        <p class="client-eyebrow">SAIT BARBER</p>
        <h2>¡Hola, <?= htmlspecialchars((string) ($_SESSION['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>!</h2>
        <p>Explora cortes, complementos, productos y paquetes antes de reservar tu próxima visita.</p>
    </div>
    <div class="client-welcome__actions">
        <a href="<?= APP_URL ?>/agendar" class="btn btn-primary">Agendar cita</a>
        <a href="<?= APP_URL ?>/mis-citas" class="btn btn-secondary">Mis citas</a>
    </div>

    <?php if (!empty($_SESSION['debe_cambiar_password'])): ?>
        <div class="alert alert-error client-welcome__notice">Debes cambiar tu contraseña inicial.</div>
    <?php endif; ?>
</section>

<section class="client-catalog-section" aria-labelledby="cuts-title">
    <header class="client-section-heading">
        <div>
            <p class="client-eyebrow">INSPIRACIÓN</p>
            <h3 id="cuts-title">Cortes que puedes pedir</h3>
        </div>
        <a href="<?= APP_URL ?>/agendar" class="client-section-link">Reserva tu corte</a>
    </header>
    <div class="client-catalog-grid">
        <?php foreach ($estilosCorte as $estilo): ?>
            <article class="client-catalog-card">
                <img
                    class="client-catalog-card__image"
                    src="<?= htmlspecialchars((string) $estilo['imagen_url'], ENT_QUOTES, 'UTF-8') ?>"
                    alt="<?= htmlspecialchars((string) $estilo['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                    loading="lazy"
                >
                <div class="client-catalog-card__body">
                    <h4><?= htmlspecialchars((string) $estilo['nombre'], ENT_QUOTES, 'UTF-8') ?></h4>
                    <p><?= htmlspecialchars((string) $estilo['descripcion'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="client-catalog-section" aria-labelledby="extras-title">
    <header class="client-section-heading">
        <div>
            <p class="client-eyebrow">PERSONALIZA TU VISITA</p>
            <h3 id="extras-title">Complementos y diseños</h3>
        </div>
    </header>
    <div class="client-catalog-grid">
        <?php foreach ($complementos as $complemento): ?>
            <article class="client-catalog-card">
                <img
                    class="client-catalog-card__image client-catalog-card__image--icon"
                    src="<?= htmlspecialchars((string) $complemento['imagen_url'], ENT_QUOTES, 'UTF-8') ?>"
                    alt="<?= htmlspecialchars((string) $complemento['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                    loading="lazy"
                >
                <div class="client-catalog-card__body">
                    <h4><?= htmlspecialchars((string) $complemento['nombre'], ENT_QUOTES, 'UTF-8') ?></h4>
                    <p><?= htmlspecialchars((string) $complemento['descripcion'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="client-catalog-section" aria-labelledby="products-title">
    <header class="client-section-heading">
        <div>
            <p class="client-eyebrow">PARA LLEVAR</p>
            <h3 id="products-title">Productos</h3>
        </div>
    </header>
    <?php if (!empty($productos)): ?>
        <div class="client-catalog-grid">
            <?php foreach ($productos as $producto): ?>
                <article class="client-catalog-card">
                    <img
                        class="client-catalog-card__image"
                        src="<?= htmlspecialchars((string) $producto['imagen_url'], ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars((string) $producto['nombre_mostrar'], ENT_QUOTES, 'UTF-8') ?>"
                        loading="lazy"
                    >
                    <div class="client-catalog-card__body">
                        <span class="client-catalog-card__tag">
                            <?= htmlspecialchars((string) $producto['categoria_etiqueta'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <h4><?= htmlspecialchars((string) $producto['nombre_mostrar'], ENT_QUOTES, 'UTF-8') ?></h4>
                        <?php if ((int) $producto['stock'] > 0): ?>
                            <small class="client-catalog-card__note">Disponible</small>
                        <?php else: ?>
                            <small class="client-catalog-card__note client-catalog-card__note--unavailable">Agotado</small>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="client-catalog-empty">No hay productos activos en el catálogo.</p>
    <?php endif; ?>
</section>

<section class="client-catalog-section" aria-labelledby="packages-title">
    <header class="client-section-heading">
        <div>
            <p class="client-eyebrow">PROMOCIONES</p>
            <h3 id="packages-title">Paquetes disponibles</h3>
        </div>
    </header>
    <?php if (!empty($paquetes)): ?>
        <div class="client-package-grid">
            <?php foreach ($paquetes as $paquete): ?>
                <article class="client-catalog-card client-catalog-card--package">
                    <div class="client-package-image">
                        <div class="client-package-image__art client-package-image__art--<?= htmlspecialchars((string) $paquete['arte_paquete'], ENT_QUOTES, 'UTF-8') ?>">
                            <img
                                src="<?= htmlspecialchars((string) $paquete['imagen_url'], ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= htmlspecialchars((string) $paquete['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                loading="lazy"
                            >
                            <?php if (in_array($paquete['arte_paquete'], ['gold', 'premium'], true)): ?>
                                <span class="client-package-image__mask client-package-image__mask--<?= htmlspecialchars((string) $paquete['arte_paquete'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="client-catalog-card__body">
                        <h4><?= htmlspecialchars((string) $paquete['nombre'], ENT_QUOTES, 'UTF-8') ?></h4>
                        <?php if (!empty($paquete['mostrar_como_promocion'])): ?>
                            <span class="client-catalog-card__tag">Consulta disponibilidad</span>
                        <?php endif; ?>
                        <?php if (!empty($paquete['descripcion'])): ?>
                            <p><?= htmlspecialchars((string) $paquete['descripcion'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <?php if (!empty($paquete['duracion_min'])): ?>
                            <small class="client-catalog-card__note">
                                <?= (int) $paquete['duracion_min'] ?> minutos · Disponible al reservar
                            </small>
                        <?php else: ?>
                            <small class="client-catalog-card__note">Confirma con el barbero antes de reservar.</small>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="client-catalog-empty">Aún no hay paquetes activos.</p>
    <?php endif; ?>
    <a href="<?= APP_URL ?>/agendar" class="btn btn-primary client-catalog-book">Elegir fecha y reservar</a>
</section>
