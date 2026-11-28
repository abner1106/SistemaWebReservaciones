<?php require dirname(__DIR__) . '/layouts/header.php'; ?>

<main class="welcome">
    <section class="welcome__card">
        <?php if (is_file(dirname(__DIR__, 3) . '/public/assets/img/logoB.png')): ?>
            <img class="welcome__logo" src="<?= APP_URL ?>/assets/img/logoB.png" alt="SaitBarber">
        <?php endif; ?>
        <h1>SaitBarber</h1>
        <p>Configuracion inicial completada.</p>
    </section>
</main>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
