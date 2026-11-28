<section class="panel review-panel">
    <h3><?= $rol === 'cliente' ? 'Comparte tu experiencia' : 'Mis reseñas' ?></h3>

    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <?php if ($rol === 'cliente'): ?>
        <?php if (empty($barberos)): ?>
            <p class="muted">No hay barberos activos disponibles para recibir reseñas.</p>
        <?php else: ?>
            <form method="POST" action="<?= APP_URL ?>/comentarios/guardar" class="review-form" data-review-form>
                <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">

                <label>Barbero
                    <select name="barbero_id" required>
                        <option value="">Selecciona un barbero</option>
                        <?php foreach ($barberos as $barbero): ?>
                            <option value="<?= (int) $barbero['id'] ?>">
                                <?= htmlspecialchars((string) $barbero['nombre_completo'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                <?php if (!empty($barbero['especialidad'])): ?>
                                    · <?= htmlspecialchars((string) $barbero['especialidad'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label>Calificación (opcional)
                    <select name="calificacion">
                        <option value="">Sin calificación</option>
                        <option value="5">5 - Excelente</option>
                        <option value="4">4 - Muy bueno</option>
                        <option value="3">3 - Bueno</option>
                        <option value="2">2 - Regular</option>
                        <option value="1">1 - Puede mejorar</option>
                    </select>
                </label>

                <label>Tu reseña
                    <textarea
                        name="texto"
                        rows="5"
                        maxlength="2000"
                        placeholder="Cuéntanos cómo fue tu experiencia..."
                        data-review-text
                        required
                    ></textarea>
                </label>

                <section class="review-preview" aria-live="polite">
                    <h4>Vista previa</h4>
                    <p data-review-preview>Tu reseña aparecerá aquí.</p>
                </section>

                <button type="submit" class="btn btn-primary">Enviar reseña</button>
            </form>
        <?php endif; ?>

        <h3 class="review-list-title">Mis reseñas enviadas</h3>
        <?php if (empty($comentarios)): ?>
            <p class="muted">Todavía no has enviado reseñas.</p>
        <?php else: ?>
            <div class="review-list">
                <?php foreach ($comentarios as $comentario): ?>
                    <article class="review-card">
                        <header>
                            <strong><?= htmlspecialchars((string) $comentario['barbero_nombre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
                            <time datetime="<?= htmlspecialchars((string) $comentario['creado_en'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= date('d/m/Y H:i', strtotime((string) $comentario['creado_en'])) ?>
                            </time>
                        </header>
                        <?php if ($comentario['calificacion'] !== null): ?>
                            <p class="review-rating">Calificación: <?= (int) $comentario['calificacion'] ?>/5</p>
                        <?php endif; ?>
                        <p class="review-text"><?= nl2br(htmlspecialchars((string) $comentario['texto'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <?php if (empty($comentarios)): ?>
            <p class="muted">Todavía no has recibido reseñas.</p>
        <?php else: ?>
            <div class="review-list">
                <?php foreach ($comentarios as $comentario): ?>
                    <article class="review-card">
                        <header>
                            <strong><?= htmlspecialchars((string) ($comentario['cliente_nombre'] ?? 'Cliente'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
                            <time datetime="<?= htmlspecialchars((string) $comentario['creado_en'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= date('d/m/Y H:i', strtotime((string) $comentario['creado_en'])) ?>
                            </time>
                        </header>
                        <?php if ($comentario['calificacion'] !== null): ?>
                            <p class="review-rating">Calificación: <?= (int) $comentario['calificacion'] ?>/5</p>
                        <?php endif; ?>
                        <p class="review-text"><?= nl2br(htmlspecialchars((string) $comentario['texto'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>
