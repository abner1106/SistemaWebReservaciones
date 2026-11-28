<section class="panel sale-panel">
    <div class="sale-panel__header">
        <div>
            <h2>Venta de productos</h2>
            <p class="muted">Agrega productos, ajusta el precio especial y aplica un descuento fijo por unidad.</p>
        </div>
    </div>

    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <form method="POST" action="<?= APP_URL ?>/ventas/guardar" data-product-sale-form>
        <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">
        <input type="hidden" name="origen" value="productos">

        <section class="sale-section sale-payment-section" aria-labelledby="product-payment-title">
            <div class="sale-section__heading">
                <div>
                    <h3 id="product-payment-title">Método de pago</h3>
                    <p>Selecciona cómo recibiste el pago de esta venta.</p>
                </div>
            </div>
            <label class="payment-method-field">Forma de pago
                <select name="metodo_pago" required>
                    <option value="efectivo">Efectivo</option>
                    <option value="tarjeta">Tarjeta</option>
                    <option value="transferencia">Transferencia</option>
                </select>
            </label>
        </section>

        <section class="sale-section" aria-labelledby="catalog-section-title">
            <div class="sale-section__heading">
                <div>
                    <h3 id="catalog-section-title">Catálogo</h3>
                    <p>Busca un producto y agrégalo a la lista de venta.</p>
                </div>
                <span class="sale-section__tag">Productos</span>
            </div>

            <?php if (empty($productos)): ?>
                <p class="product-empty-state">No hay productos con stock disponible.</p>
            <?php else: ?>
                <p class="product-added-message" data-product-added-message role="status" aria-live="polite" hidden></p>
                <label class="product-search">
                    Buscar producto
                    <input
                        type="search"
                        data-product-search
                        aria-controls="product-catalog"
                        aria-describedby="product-search-empty"
                        placeholder="Escribe el nombre del producto..."
                        autocomplete="off"
                    >
                </label>

                <div class="products-grid" id="product-catalog">
                    <?php foreach ($productos as $producto): ?>
                        <?php $precioCatalogo = number_format((float) $producto['precio_venta'], 2, '.', ''); ?>
                        <article
                            class="product-catalog-card"
                            data-product-card
                            data-product-id="<?= (int) $producto['id'] ?>"
                            data-product-name="<?= htmlspecialchars((string) $producto['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                            data-product-price="<?= $precioCatalogo ?>"
                            data-product-stock="<?= (int) $producto['stock'] ?>"
                            data-product-search-text="<?= htmlspecialchars((string) $producto['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                            <div class="product-catalog-card__details">
                                <h4><?= htmlspecialchars((string) $producto['nombre'], ENT_QUOTES, 'UTF-8') ?></h4>
                                <span class="product-option__price">$<?= number_format((float) $producto['precio_venta'], 2) ?></span>
                                <small>Stock disponible: <?= (int) $producto['stock'] ?></small>
                            </div>
                            <button type="button" class="btn btn-secondary product-add-button" data-add-product>
                                Agregar
                            </button>
                        </article>
                    <?php endforeach; ?>
                </div>
                <p class="product-empty-state" id="product-search-empty" hidden>No se encontraron productos con ese nombre.</p>
            <?php endif; ?>
        </section>

        <section class="sale-section" aria-labelledby="cart-section-title">
            <div class="sale-section__heading">
                <div>
                    <h3 id="cart-section-title">Lista de productos agregados</h3>
                    <p>Ajusta cantidad, precio especial y descuento fijo por unidad.</p>
                </div>
                <span class="sale-section__tag" data-cart-count>0 productos</span>
            </div>

            <div class="sale-cart-list" data-sale-cart></div>
            <p class="product-empty-state" data-cart-empty>No has agregado productos a esta venta.</p>

            <div class="sale-cart-summary" aria-live="polite">
                <div><span>Subtotal</span><strong data-cart-subtotal>$0.00</strong></div>
                <div><span>Descuento</span><strong data-cart-discount>$0.00</strong></div>
                <div class="sale-cart-summary__total"><span>Total a cobrar</span><strong data-cart-total>$0.00</strong></div>
            </div>
        </section>

        <button type="submit" class="btn btn-primary w-100 sale-submit" data-submit-sale disabled>Registrar venta</button>
    </form>
</section>
