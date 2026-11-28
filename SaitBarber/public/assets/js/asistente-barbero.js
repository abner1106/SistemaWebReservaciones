document.querySelectorAll('[data-assistant-form]').forEach((form) => {
    const chat = document.querySelector('[data-assistant-chat]');
    const widget = form.closest('[data-assistant-widget]');
    const panel = widget?.querySelector('[data-assistant-window]');
    const toggle = widget?.querySelector('[data-assistant-toggle]');
    const close = widget?.querySelector('[data-assistant-close]');
    const input = form.querySelector('[name="pregunta"]');
    const submit = form.querySelector('[data-assistant-submit]');

    if (!chat || !panel || !toggle || !input || !submit) {
        return;
    }

    const setOpen = (isOpen) => {
        panel.hidden = !isOpen;
        toggle.setAttribute('aria-expanded', String(isOpen));
        widget?.classList.toggle('assistant-widget--open', isOpen);
        if (isOpen) {
            input.focus();
        } else {
            toggle.focus();
        }
    };

    toggle.addEventListener('click', () => {
        setOpen(panel.hidden);
    });

    close?.addEventListener('click', () => setOpen(false));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) {
            setOpen(false);
        }
    });

    const addMessage = (message, sender) => {
        const element = document.createElement('p');
        element.className = `assistant-message assistant-message--${sender}`;
        element.textContent = message;
        chat.append(element);
        chat.scrollTop = chat.scrollHeight;
    };

    const sendQuestion = async (question) => {
        const value = question.trim();
        if (!value || submit.disabled) {
            return;
        }

        addMessage(value, 'user');
        input.value = '';
        submit.disabled = true;

        try {
            const body = new URLSearchParams(new FormData(form));
            body.set('pregunta', value);
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body,
                credentials: 'same-origin',
            });
            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.error || 'No se pudo responder la pregunta.');
            }

            addMessage(data.reply, 'bot');
        } catch (error) {
            addMessage(error instanceof Error ? error.message : 'Ocurrió un error al consultar.', 'error');
        } finally {
            submit.disabled = false;
            input.focus();
        }
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        sendQuestion(input.value);
    });

    document.querySelectorAll('[data-assistant-suggestion]').forEach((button) => {
        button.addEventListener('click', () => {
            sendQuestion(button.dataset.assistantSuggestion || '');
        });
    });

    if (document.querySelector('[data-assistant-auto-open]')) {
        setOpen(true);
    }
});
