<section class="panel">
    <h3>Administración de productos</h3>

    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <form method="POST" action="<?= APP_URL ?>/productos/guardar" class="inline-filter">
        <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">
        <label class="product-create-field">Nombre
            <input type="text" name="nombre" maxlength="120" required>
        </label>
        <label class="product-create-field product-create-field--price">Precio ($)
            <input type="number" step="0.01" min="0.01" max="99999999.99" name="precio" required>
        </label>
        <label class="product-create-field product-create-field--stock">Stock
            <input type="number" min="0" max="1000000" step="1" name="stock" required>
        </label>
        <button type="submit" class="btn btn-primary">Agregar</button>
    </form>

    <div style="overflow-x: auto;">
        <table class="table">
            <thead>
                <tr>
                    <th>Producto</th>
                    <th>Precio</th>
                    <th>Stock</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($productos)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center;">No hay productos registrados.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($productos as $producto): ?>
                    <?php
                    $productoId = (int) $producto['id'];
                    $activo = (int) $producto['activo'] === 1;
                    ?>
                    <?php $stock = (int) $producto['stock']; ?>
                    <tr>
                        <td>
                            <input
                                class="product-inline-edit"
                                type="text"
                                name="nombre"
                                form="producto-editar-<?= $productoId ?>"
                                value="<?= htmlspecialchars((string) $producto['nombre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                maxlength="120"
                                aria-label="Nombre del producto"
                                required
                            >
                        </td>
                        <td>
                            <input
                                class="product-inline-edit product-inline-edit--number"
                                type="number"
                                name="precio"
                                form="producto-editar-<?= $productoId ?>"
                                value="<?= htmlspecialchars(number_format((float) $producto['precio_venta'], 2, '.', ''), ENT_QUOTES, 'UTF-8') ?>"
                                min="0.01"
                                max="99999999.99"
                                step="0.01"
                                aria-label="Precio del producto"
                                required
                            >
                        </td>
                        <td>
                            <input
                                class="product-inline-edit product-inline-edit--number"
                                type="number"
                                name="stock"
                                form="producto-editar-<?= $productoId ?>"
                                value="<?= $stock ?>"
                                min="0"
                                max="1000000"
                                step="1"
                                aria-label="Stock del producto"
                                required
                            >
                        </td>
                        <td>
                            <span class="badge badge-<?= $activo ? 'ok' : 'error' ?>">
                                <?= $activo ? 'Activo' : 'Inactivo' ?>
                            </span>
                            <?php if ($activo): ?>
                                <small class="product-stock-note">
                                    <?= $stock ?> unidades<?= $stock <= (int) $producto['stock_minimo'] ? ' · Stock bajo' : '' ?>
                                </small>
                            <?php endif; ?>
                        </td>
                        <td class="product-actions">
                            <form id="producto-editar-<?= $productoId ?>" method="POST" action="<?= APP_URL ?>/productos/actualizar">
                                <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">
                                <input type="hidden" name="producto_id" value="<?= $productoId ?>">
                                <button type="submit" class="btn btn-primary">Guardar</button>
                            </form>
                            <?php if ($activo): ?>
                                <form method="POST" action="<?= APP_URL ?>/productos/eliminar" data-confirm="¿Eliminar este producto del catálogo? Se conservará el historial de ventas.">
                                    <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">
                                    <input type="hidden" name="producto_id" value="<?= $productoId ?>">
                                    <button type="submit" class="btn btn-secondary">Eliminar</button>
                                </form>
                            <?php else: ?>
                                <form method="POST" action="<?= APP_URL ?>/productos/activar">
                                    <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">
                                    <input type="hidden" name="producto_id" value="<?= $productoId ?>">
                                    <button type="submit" class="btn btn-secondary">Reactivar</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
