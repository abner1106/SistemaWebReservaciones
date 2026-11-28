<section class="panel">
    <h3>Buscar reservaciones</h3>
    <form method="GET" action="<?= APP_URL ?>/buscar" class="search-form">
        <div class="sale-fields">
            <label>Texto libre
                <input
                    type="search"
                    name="q"
                    maxlength="200"
                    value="<?= htmlspecialchars((string) $filtros['q'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    placeholder="Cliente, barbero, servicio o estado"
                >
            </label>
            <label>ID de cita
                <input
                    type="number"
                    name="cita_id"
                    min="1"
                    step="1"
                    value="<?= htmlspecialchars((string) ($filtros['cita_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                >
            </label>
            <label>Estado
                <select name="estado">
                    <option value="">Todos</option>
                    <?php foreach ($estados as $estado): ?>
                        <option value="<?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?>" <?= $filtros['estado'] === $estado ? 'selected' : '' ?>>
                            <?= htmlspecialchars(ucfirst($estado), ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Desde
                <input type="date" name="desde" value="<?= htmlspecialchars((string) ($filtros['desde'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            </label>
            <label>Hasta
                <input type="date" name="hasta" value="<?= htmlspecialchars((string) ($filtros['hasta'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            </label>
            <?php if ($rol === 'admin'): ?>
                <label>Barbero
                    <select name="barbero_id">
                        <option value="">Todos</option>
                        <?php foreach ($barberos as $barbero): ?>
                            <option value="<?= (int) $barbero['id'] ?>" <?= (int) ($filtros['barbero_id'] ?? 0) === (int) $barbero['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string) $barbero['nombre_completo'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endif; ?>
            <label>Ordenar por
                <select name="orden">
                    <?php foreach (['fecha' => 'Fecha', 'cliente' => 'Cliente', 'barbero' => 'Barbero', 'estado' => 'Estado'] as $valor => $etiqueta): ?>
                        <option value="<?= $valor ?>" <?= $filtros['orden'] === $valor ? 'selected' : '' ?>>
                            <?= $etiqueta ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Dirección
                <select name="direccion">
                    <option value="desc" <?= $filtros['direccion'] === 'desc' ? 'selected' : '' ?>>Descendente</option>
                    <option value="asc" <?= $filtros['direccion'] === 'asc' ? 'selected' : '' ?>>Ascendente</option>
                </select>
            </label>
        </div>
        <button type="submit" class="btn btn-primary">Buscar</button>
    </form>

    <?php if ($errores !== []): ?>
        <div class="alert alert-error" role="alert">
            <?php foreach ($errores as $error): ?>
                <p><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <p class="search-summary">
        Resultados para:
        <strong><?= $filtros['q'] !== '' ? htmlspecialchars((string) $filtros['q'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : 'todas las citas' ?></strong>
        · <?= count($citas) ?> resultado(s)
    </p>

    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th>Fecha / hora</th>
                    <th>Cliente</th>
                    <th>Barbero</th>
                    <th>Servicio</th>
                    <th>Estado</th>
                    <th>Precio</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($citas === []): ?>
                    <tr><td colspan="6" class="search-empty">No se encontraron citas con esos criterios.</td></tr>
                <?php else: ?>
                    <?php foreach ($citas as $cita): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars((string) $cita['fecha'], ENT_QUOTES, 'UTF-8') ?><br>
                                <small><?= htmlspecialchars(substr((string) $cita['hora_inicio'], 0, 5), ENT_QUOTES, 'UTF-8') ?></small>
                            </td>
                            <td><?= htmlspecialchars((string) $cita['cliente_nombre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $cita['barbero_nombre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $cita['servicio_nombre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(ucfirst((string) $cita['estado']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td>$<?= number_format((float) $cita['precio_acordado'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
