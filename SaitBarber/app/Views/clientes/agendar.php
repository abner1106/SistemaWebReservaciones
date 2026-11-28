<section class="panel">
    <h3>Agenda una nueva cita</h3>

    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <?php if (empty($barberos) || (empty($servicios) && empty($paquetes))): ?>
        <p class="muted">No hay barberos, servicios o paquetes disponibles en este momento.</p>
    <?php else: ?>
        <form
            method="POST"
            action="<?= APP_URL ?>/agendar"
            class="reservation-form"
            data-booking-calendar
            data-availability-url="<?= APP_URL ?>/agendar/disponibilidad"
        >
            <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">

            <div class="sale-fields">
                <label>Barbero
                    <select name="barbero_id" required data-booking-barber>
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
                <label>Tipo de servicio o paquete
                    <select name="opcion" required data-booking-service>
                        <option value="">Selecciona un servicio o paquete</option>
                        <?php if (!empty($servicios)): ?>
                            <optgroup label="Servicios">
                                <?php foreach ($servicios as $servicio): ?>
                                    <option value="servicio:<?= (int) $servicio['id'] ?>">
                                        <?= htmlspecialchars((string) $servicio['nombre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                        · <?= (int) $servicio['duracion_min'] ?> min
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                        <?php if (!empty($paquetes)): ?>
                            <optgroup label="Paquetes">
                                <?php foreach ($paquetes as $paquete): ?>
                                    <option value="paquete:<?= (int) $paquete['id'] ?>">
                                        <?= htmlspecialchars((string) $paquete['nombre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                        · <?= (int) $paquete['duracion_min'] ?> min
                                        · $<?= number_format((float) $paquete['precio'], 2) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                    </select>
                </label>
            </div>
            <p class="muted booking-service-hint">
                Referencia: un corte de cabello tarda aproximadamente 30-45 minutos; corte más barba, 1 hora.
                Los paquetes activos aparecen en la lista con su duración y precio; el calendario reserva el tiempo indicado en cada opción.
            </p>

            <section class="booking-calendar" aria-labelledby="booking-calendar-title">
                <div class="booking-calendar__header">
                    <h4 id="booking-calendar-title">Elige fecha y hora</h4>
                    <div class="booking-calendar__navigation">
                        <button type="button" class="btn btn-secondary" data-calendar-previous aria-label="Mes anterior">‹</button>
                        <strong data-calendar-month></strong>
                        <button type="button" class="btn btn-secondary" data-calendar-next aria-label="Mes siguiente">›</button>
                    </div>
                </div>
                <p class="muted" data-calendar-message aria-live="polite">
                    Selecciona un barbero y un servicio para consultar su disponibilidad.
                </p>
                <div class="booking-calendar__weekdays" aria-hidden="true">
                    <span>Dom</span><span>Lun</span><span>Mar</span><span>Mié</span><span>Jue</span><span>Vie</span><span>Sáb</span>
                </div>
                <div class="booking-calendar__days" data-calendar-days role="group" aria-label="Días disponibles"></div>
                <div class="booking-calendar__legend" aria-label="Leyenda del calendario">
                    <span><i class="is-available"></i>Disponible</span>
                    <span><i class="is-closed"></i>Sin servicio</span>
                    <span><i class="is-full"></i>Sin horarios</span>
                </div>
            </section>

            <input type="hidden" name="fecha" data-booking-date>
            <label>Hora disponible
                <select name="hora_inicio" required data-booking-time disabled>
                    <option value="">Elige primero un día disponible</option>
                </select>
            </label>

            <div class="booking-availability-check">
                <button type="button" class="btn btn-secondary" data-booking-check>
                    Comprobar si el horario sigue disponible
                </button>
                <p class="muted" data-booking-check-message aria-live="polite"></p>
            </div>
            <button type="submit" class="btn btn-primary" data-booking-submit disabled>Confirmar cita</button>
            <a href="<?= APP_URL ?>/mis-citas" class="btn btn-secondary">Ver mis citas</a>
        </form>
    <?php endif; ?>
</section>
