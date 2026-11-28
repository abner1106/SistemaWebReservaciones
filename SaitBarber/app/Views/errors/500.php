<section class="error-page" aria-labelledby="error-title">
    <div class="error-card error-card--text">
        <div class="error-card__content">
            <p class="error-card__eyebrow">Error 500</p>
            <h1 id="error-title">Tuvimos un problema</h1>
            <p class="error-card__message">
                <?= htmlspecialchars($mensaje ?? 'Ocurrió un error inesperado. Inténtalo de nuevo más tarde.', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            </p>
            <div class="acciones">
                <a class="btn btn-primary" href="<?= APP_URL ?>/">Volver al inicio</a>
            </div>
        </div>
    </div>
</section>