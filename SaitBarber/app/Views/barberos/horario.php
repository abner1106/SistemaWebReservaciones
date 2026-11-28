<section class="panel">
    <h3>Horario semanal</h3>
    <p>Configura aquí tus días y horas habituales. Marca <strong>Abierto</strong> y elige cuándo abres y cierras. Si no trabajarás un día de la semana, deja su casilla desmarcada.</p>
    <p class="muted">Ejemplo: para atender de 2:00 p. m. a 9:00 p. m., selecciona 14:00 como apertura y 21:00 como cierre. Usa la sección de abajo si solo cambiarás una fecha.</p>

    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <form method="POST" action="<?= APP_URL ?>/horario/semanal" class="schedule-form">
        <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">
        <div class="table-wrapper">
            <table class="table schedule-table">
                <thead>
                    <tr><th>Día</th><th>¿Trabajas?</th><th>Hora de apertura</th><th>Hora de cierre</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($dias as $numero => $nombre): ?>
                        <?php $intervalo = $horarios[$numero][0] ?? null; ?>
                        <tr>
                            <th scope="row"><?= htmlspecialchars($nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></th>
                            <td>
                                <label class="schedule-toggle">
                                    <input type="checkbox" name="horario[<?= $numero ?>][activo]" value="1" <?= $intervalo ? 'checked' : '' ?>>
                                    Abierto
                                </label>
                            </td>
                            <td><input type="time" name="horario[<?= $numero ?>][inicio]" value="<?= htmlspecialchars((string) ($intervalo['inicio'] ?? '09:00'), ENT_QUOTES, 'UTF-8') ?>"></td>
                            <td><input type="time" name="horario[<?= $numero ?>][fin]" value="<?= htmlspecialchars((string) ($intervalo['fin'] ?? '18:00'), ENT_QUOTES, 'UTF-8') ?>"></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <button type="submit" class="btn btn-primary">Guardar horario semanal</button>
    </form>
</section>

<section class="panel">
    <h3>Cerrar o cambiar el horario de una fecha</h3>
    <ol class="schedule-instructions">
        <li>Selecciona la fecha exacta que cambiará.</li>
        <li>Elige <strong>No trabajaré ese día</strong> para cerrar todo el día, o <strong>Abriré con otro horario</strong> para atender en horas distintas a las habituales.</li>
        <li>Si abrirás, indica las horas y guarda. El cambio aplica solo a esa fecha.</li>
    </ol>
    <p class="muted">Ejemplo: para abrir solo ese día de 2:00 p. m. a 9:00 p. m., elige “Abriré con otro horario”, escribe 14:00 y 21:00. Si ya hay citas pendientes o confirmadas que quedarían fuera, el sistema no guardará el cambio.</p>

    <form method="POST" action="<?= APP_URL ?>/horario/excepcion" class="schedule-exception-form">
        <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">
        <label>¿Qué día cambiará?
            <input type="date" name="fecha" required min="<?= date('Y-m-d') ?>">
        </label>
        <label>¿Qué harás ese día?
            <select name="tipo" data-schedule-type>
                <option value="cerrado">No trabajaré ese día (cerrado)</option>
                <option value="horario">Abriré con otro horario</option>
            </select>
        </label>
        <div class="schedule-special-hours" data-schedule-hours hidden>
            <label>Abriré a las
                <input type="time" name="inicio">
            </label>
            <label>Cerraré a las
                <input type="time" name="fin">
            </label>
        </div>
        <button type="submit" class="btn btn-primary" data-schedule-submit>Marcar como día sin servicio</button>
    </form>

    <h4>Próximos cambios</h4>
    <?php if (empty($excepciones)): ?>
        <p class="muted">No hay cierres ni horarios especiales próximos.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table class="table">
                <thead><tr><th>Fecha</th><th>Disponibilidad</th><th>Acción</th></tr></thead>
                <tbody>
                    <?php foreach ($excepciones as $excepcion): ?>
                        <?php $cerrado = (int) $excepcion['sin_servicio'] === 1; ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime((string) $excepcion['fecha'])) ?></td>
                            <td><?= $cerrado ? 'Sin servicio' : htmlspecialchars(substr((string) $excepcion['hora_inicio'], 0, 5) . ' - ' . substr((string) $excepcion['hora_fin'], 0, 5), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <form method="POST" action="<?= APP_URL ?>/horario/excepcion/eliminar">
                                    <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">
                                    <input type="hidden" name="fecha" value="<?= htmlspecialchars((string) $excepcion['fecha'], ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="btn btn-secondary">Quitar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
