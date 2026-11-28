<section class="error-page" aria-labelledby="error-title">
    <div class="error-card">
        <div class="error-card__content">
            <p class="error-card__eyebrow">Error 404</p>
            <h1 id="error-title">No encontramos esa página</h1>
            <p class="error-card__message">
                Puede que el enlace esté desactualizado o que la página se haya movido. Revisa la dirección o vuelve al
                inicio.
            </p>
            <div class="acciones">
                <a class="btn btn-primary" href="<?= APP_URL ?>/">Volver al inicio</a>
            </div>
        </div>
        <img class="error-card__image" src="<?= APP_URL ?>/assets/img/no_encontrada.png" alt="Página no encontrada">
    </div>
</section>