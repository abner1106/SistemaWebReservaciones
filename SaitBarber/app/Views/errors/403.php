<section class="error-page" aria-labelledby="error-title">
    <div class="error-card">
        <div class="error-card__content">
            <p class="error-card__eyebrow">Error 403</p>
            <h1 id="error-title">Acceso prohibido</h1>
            <p class="error-card__message">
                No tienes permiso para acceder a esta página. Si crees que esto es un error, inicia sesión con una cuenta autorizada.
            </p>
            <div class="acciones">
                <a class="btn btn-primary" href="<?= APP_URL ?>/">Volver al inicio</a>
                <a class="btn btn-secondary" href="<?= APP_URL ?>/login">Iniciar sesión</a>
            </div>
        </div>
        <img
            class="error-card__image"
            src="<?= APP_URL ?>/assets/img/prohibido.png"
            alt="Acceso prohibido"
        >
    </div>
</section>