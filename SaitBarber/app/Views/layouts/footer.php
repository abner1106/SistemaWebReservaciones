<?php if ($isLogged): ?>
        </div>
<?php else: ?>
    </main>
<?php endif; ?>

<footer class="footer">
    <small class="footer-content">
        <span>© <?= date('Y') ?> <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></span>
        <span>Elaborado por CodeMonkeys · Soporte al:</span>
        <a class="footer-contact" href="https://wa.me/529511143541" target="_blank" rel="noopener noreferrer">
            <img src="<?= APP_URL ?>/assets/img/whatsapp_109861.ico" alt="" aria-hidden="true">
            <span>951 114 35 41</span>
        </a>
    </small>
</footer>

<?php if ($isLogged): ?>
    </main>
<?php endif; ?>

<?php if ($isLogged && $rol === 'barbero'): ?>
    <?php $assistantPage = str_contains((string) parse_url($currentUrl, PHP_URL_PATH), '/asistente'); ?>
    <div class="assistant-widget<?= $assistantPage ? ' assistant-widget--page' : '' ?>" data-assistant-widget>
        <button
            type="button"
            class="assistant-launcher"
            data-assistant-toggle
            aria-expanded="false"
            aria-controls="assistant-window"
            aria-haspopup="dialog"
        >
            <span class="assistant-launcher__icon" aria-hidden="true">✦</span>
            <span>Asistente</span>
        </button>

        <section
            class="assistant-window"
            id="assistant-window"
            data-assistant-window
            role="dialog"
            aria-labelledby="assistant-title"
            aria-modal="false"
            hidden
        >
            <header class="assistant-window__header">
                <span class="assistant-window__avatar" aria-hidden="true">✦</span>
                <div>
                    <h2 id="assistant-title">Tu asistente</h2>
                    <p>Consultas de tu barbería, al instante</p>
                </div>
                <button type="button" class="assistant-window__close" data-assistant-close aria-label="Cerrar asistente">×</button>
            </header>

            <div class="assistant-shortcuts" aria-label="Preguntas rápidas">
                <button type="button" data-assistant-suggestion="¿Cuántas citas tengo hoy?">Citas hoy</button>
                <button type="button" data-assistant-suggestion="¿Qué citas tuve ayer?">Citas ayer</button>
                <button type="button" data-assistant-suggestion="¿Qué cancelaciones hubo ayer?">Cancelaciones ayer</button>
                <button type="button" data-assistant-suggestion="¿Cuánto vendí ayer?">Ventas ayer</button>
                <button type="button" data-assistant-suggestion="¿Qué productos vendí ayer?">Productos ayer</button>
                <button type="button" data-assistant-suggestion="¿Cuántos cortes llevo ayer?">Cortes ayer</button>
                <button type="button" data-assistant-suggestion="¿Qué productos tienen stock bajo?">Stock bajo</button>
            </div>

            <div class="assistant-chat" data-assistant-chat aria-live="polite" aria-label="Conversación">
                <p class="assistant-message assistant-message--bot">
                    ¡Hola, <?= htmlspecialchars((string) ($_SESSION['nombre'] ?? 'barbero'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>! ¿Qué quieres revisar? Puedo buscar tus citas, ventas y cancelaciones de ayer, hoy, anteayer o una fecha específica.
                </p>
            </div>

            <form class="assistant-form" data-assistant-form action="<?= APP_URL ?>/asistente/preguntar" method="POST">
                <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">
                <div class="assistant-form__controls">
                    <input
                        id="assistant-question"
                        name="pregunta"
                        type="text"
                        maxlength="300"
                        required
                        aria-label="Escribe tu pregunta"
                        placeholder="Ej. ¿Qué vendí ayer?"
                        autocomplete="off"
                    >
                    <button type="submit" class="assistant-send" data-assistant-submit aria-label="Enviar pregunta">↑</button>
                </div>
                <p class="assistant-footnote">Datos privados de tu cuenta · sin IA externa</p>
            </form>
        </section>
    </div>
<?php endif; ?>

<script src="<?= APP_URL ?>/assets/js/app.js"></script>
<?php if ($isLogged && $rol === 'barbero'): ?>
    <script src="<?= APP_URL ?>/assets/js/asistente-barbero.js"></script>
<?php endif; ?>
</body>
</html>