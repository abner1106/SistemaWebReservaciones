<section class="panel sale-panel">
    <div class="sale-panel__header">
        <div>
            <h2>Registrar cobro</h2>
            <p class="muted">La fecha y hora se guardan automáticamente.</p>
        </div>
    </div>

    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <form method="POST" action="<?= APP_URL ?>/ventas/guardar">
        <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">
        <input type="hidden" name="origen" value="corte">

        <section class="sale-section" aria-labelledby="service-section-title">
            <div class="sale-section__heading">
                <div>
                    <h3 id="service-section-title">Cobro del corte</h3>
                    <p>Registra el servicio realizado.</p>
                </div>
                <span class="sale-section__tag">Servicio</span>
            </div>

            <div class="sale-fields">
                <label>Monto cobrado ($)
                    <input type="number" name="monto_corte" step="0.01" min="0" placeholder="0.00">
                </label>

                <label>Nombre del corte o cliente <span>(opcional)</span>
                    <input type="text" name="nombre_corte" placeholder="Ej. Fade, Juan...">
                </label>

                <label>Método de pago
                    <select name="metodo_pago" required>
                        <option value="efectivo">Efectivo</option>
                        <option value="tarjeta">Tarjeta</option>
                        <option value="transferencia">Transferencia</option>
                    </select>
                </label>
            </div>
        </section>

        <button type="submit" class="btn btn-primary w-100 sale-submit">Cobrar y registrar</button>
    </form>
</section>
