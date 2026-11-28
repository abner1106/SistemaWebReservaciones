document.querySelectorAll('[data-product-search]').forEach((search) => {
    const list = document.getElementById(search.getAttribute('aria-controls'));
    const emptyMessage = document.getElementById('product-search-empty');

    if (!list || !emptyMessage) {
        return;
    }

    const cards = Array.from(list.querySelectorAll('[data-product-card]'));
    const normalize = (value) => value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase();

    search.addEventListener('input', () => {
        const query = normalize(search.value.trim());
        let visibleCount = 0;

        cards.forEach((card) => {
            const searchText = card.dataset.productSearchText || card.textContent;
            const matches = normalize(searchText).includes(query);
            card.hidden = !matches;
            visibleCount += matches ? 1 : 0;
        });

        emptyMessage.hidden = visibleCount > 0;
    });
});

const productSaleForm = document.querySelector('[data-product-sale-form]');

if (productSaleForm) {
    const catalog = productSaleForm.querySelector('#product-catalog');
    const cartList = productSaleForm.querySelector('[data-sale-cart]');
    const cartEmpty = productSaleForm.querySelector('[data-cart-empty]');
    const cartCount = productSaleForm.querySelector('[data-cart-count]');
    const cartSubtotal = productSaleForm.querySelector('[data-cart-subtotal]');
    const cartDiscount = productSaleForm.querySelector('[data-cart-discount]');
    const cartTotal = productSaleForm.querySelector('[data-cart-total]');
    const submitButton = productSaleForm.querySelector('[data-submit-sale]');
    const addedMessage = productSaleForm.querySelector('[data-product-added-message]');
    const cartItems = new Map();
    let messageTimeout;

    const formatMoney = (value) => `$${value.toFixed(2)}`;

    const notify = (message, isError = false) => {
        if (!addedMessage) {
            return;
        }

        window.clearTimeout(messageTimeout);
        addedMessage.textContent = message;
        addedMessage.classList.toggle('is-error', isError);
        addedMessage.hidden = false;
        messageTimeout = window.setTimeout(() => {
            addedMessage.hidden = true;
        }, 3500);
    };

    const makeField = (labelText, input) => {
        const label = document.createElement('label');
        label.className = 'product-cart-field';
        label.append(document.createTextNode(labelText), input);
        return label;
    };

    const createCartItem = (product) => {
        const row = document.createElement('article');
        row.className = 'product-cart-item';
        row.dataset.productId = product.id;

        const heading = document.createElement('div');
        heading.className = 'product-cart-item__heading';

        const productInfo = document.createElement('div');
        const name = document.createElement('h4');
        name.textContent = product.name;
        const catalogPrice = document.createElement('p');
        catalogPrice.textContent = `Precio de catálogo: ${formatMoney(product.price)} · Stock: ${product.stock}`;
        productInfo.append(name, catalogPrice);

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'product-remove-button';
        removeButton.textContent = 'Quitar';
        removeButton.setAttribute('aria-label', `Quitar ${product.name} de la venta`);
        heading.append(productInfo, removeButton);

        const fields = document.createElement('div');
        fields.className = 'product-cart-item__fields';

        const quantityInput = document.createElement('input');
        quantityInput.type = 'number';
        quantityInput.name = `productos[${product.id}][cantidad]`;
        quantityInput.min = '1';
        quantityInput.max = String(product.stock);
        quantityInput.step = '1';
        quantityInput.value = '1';
        quantityInput.required = true;

        const specialPriceInput = document.createElement('input');
        specialPriceInput.type = 'number';
        specialPriceInput.name = `productos[${product.id}][precio_especial]`;
        specialPriceInput.min = '0.01';
        specialPriceInput.step = '0.01';
        specialPriceInput.placeholder = product.price.toFixed(2);
        specialPriceInput.setAttribute('aria-label', `Precio especial por unidad para ${product.name}`);

        const discountInput = document.createElement('input');
        discountInput.type = 'number';
        discountInput.name = `productos[${product.id}][descuento]`;
        discountInput.min = '0';
        discountInput.step = '0.01';
        discountInput.value = '0';
        discountInput.required = true;

        fields.append(
            makeField('Cantidad', quantityInput),
            makeField('Precio especial por unidad (opcional)', specialPriceInput),
            makeField('Descuento fijo por unidad', discountInput)
        );

        const lineTotal = document.createElement('p');
        lineTotal.className = 'product-cart-item__total';
        lineTotal.setAttribute('aria-live', 'polite');

        row.append(heading, fields, lineTotal);

        const item = {
            product,
            row,
            quantityInput,
            specialPriceInput,
            discountInput,
            lineTotal,
        };

        [quantityInput, specialPriceInput, discountInput].forEach((input) => {
            input.addEventListener('input', updateSummary);
        });

        removeButton.addEventListener('click', () => {
            cartItems.delete(product.id);
            row.remove();
            updateSummary();
            notify(`${product.name} se quitó de la venta.`);
        });

        return item;
    };

    const updateSummary = () => {
        let subtotal = 0;
        let discount = 0;
        let total = 0;
        let units = 0;

        cartItems.forEach((item) => {
            const quantity = Number(item.quantityInput.value);
            const specialPriceValue = item.specialPriceInput.value.trim();
            const unitPrice = specialPriceValue === ''
                ? item.product.price
                : Number(specialPriceValue);
            const unitDiscount = Number(item.discountInput.value);
            const quantityValid = Number.isInteger(quantity)
                && quantity >= 1
                && quantity <= item.product.stock;
            const priceValid = Number.isFinite(unitPrice) && unitPrice > 0;
            const discountValid = Number.isFinite(unitDiscount)
                && unitDiscount >= 0
                && unitDiscount < unitPrice;

            item.quantityInput.setCustomValidity(quantityValid ? '' : 'La cantidad debe estar dentro del stock disponible.');
            item.specialPriceInput.setCustomValidity(priceValid ? '' : 'El precio especial debe ser mayor que cero.');
            item.discountInput.setCustomValidity(discountValid ? '' : 'El descuento debe ser menor que el precio por unidad.');

            const valid = quantityValid && priceValid && discountValid;
            item.row.classList.toggle('is-invalid', !valid);

            if (!valid) {
                item.lineTotal.textContent = 'Revisa la cantidad, el precio o el descuento.';
                return;
            }

            const lineSubtotal = unitPrice * quantity;
            const lineDiscount = unitDiscount * quantity;
            subtotal += lineSubtotal;
            discount += lineDiscount;
            total += lineSubtotal - lineDiscount;
            units += quantity;
            item.lineTotal.textContent = `Total del producto: ${formatMoney(lineSubtotal - lineDiscount)}`;
        });

        cartCount.textContent = `${units} ${units === 1 ? 'producto' : 'productos'}`;
        cartSubtotal.textContent = formatMoney(subtotal);
        cartDiscount.textContent = formatMoney(discount);
        cartTotal.textContent = formatMoney(total);
        cartEmpty.hidden = cartItems.size > 0;
        submitButton.disabled = cartItems.size === 0;

        if (catalog) {
            catalog.querySelectorAll('[data-add-product]').forEach((button) => {
                const card = button.closest('[data-product-card]');
                const existing = cartItems.get(card.dataset.productId);
                button.disabled = Boolean(
                    existing && Number(existing.quantityInput.value) >= existing.product.stock
                );
            });
        }

    };

    if (catalog) {
        catalog.querySelectorAll('[data-add-product]').forEach((button) => {
            button.addEventListener('click', () => {
                const card = button.closest('[data-product-card]');
                const product = {
                    id: card.dataset.productId,
                    name: card.dataset.productName,
                    price: Number(card.dataset.productPrice),
                    stock: Number(card.dataset.productStock),
                };
                const existing = cartItems.get(product.id);

                if (existing) {
                    const quantity = Number(existing.quantityInput.value);
                    if (quantity >= product.stock) {
                        notify(`No hay más stock disponible de ${product.name}.`, true);
                        return;
                    }
                    existing.quantityInput.value = String(quantity + 1);
                } else {
                    const item = createCartItem(product);
                    cartItems.set(product.id, item);
                    cartList.append(item.row);
                }

                updateSummary();
                notify(`${product.name} agregado a la venta.`);
            });
        });
    }

    productSaleForm.addEventListener('submit', (event) => {
        updateSummary();

        if (cartItems.size === 0) {
            event.preventDefault();
            notify('Agrega al menos un producto antes de registrar la venta.', true);
            return;
        }

        const invalidInput = productSaleForm.querySelector(':invalid');
        if (invalidInput) {
            event.preventDefault();
            invalidInput.reportValidity();
        }
    });
}

document.querySelectorAll('[data-review-form]').forEach((form) => {
    const textarea = form.querySelector('[data-review-text]');
    const preview = form.querySelector('[data-review-preview]');

    if (!textarea || !preview) {
        return;
    }

    textarea.addEventListener('input', () => {
        preview.textContent = textarea.value || 'Tu reseña aparecerá aquí.';
    });
});

document.querySelectorAll('[data-booking-calendar]').forEach((form) => {
    const barber = form.querySelector('[data-booking-barber]');
    const service = form.querySelector('[data-booking-service]');
    const monthLabel = form.querySelector('[data-calendar-month]');
    const daysContainer = form.querySelector('[data-calendar-days]');
    const message = form.querySelector('[data-calendar-message]');
    const dateInput = form.querySelector('[data-booking-date]');
    const timeSelect = form.querySelector('[data-booking-time]');
    const submitButton = form.querySelector('[data-booking-submit]');
    const previousButton = form.querySelector('[data-calendar-previous]');
    const nextButton = form.querySelector('[data-calendar-next]');
    const today = new Date();
    let month = new Date(today.getFullYear(), today.getMonth(), 1);
    let availableDays = {};
    let selectedDay = '';
    let requestNumber = 0;

    const dateKey = (year, monthIndex, day) => [
        year,
        String(monthIndex + 1).padStart(2, '0'),
        String(day).padStart(2, '0'),
    ].join('-');

    const resetSelection = () => {
        selectedDay = '';
        dateInput.value = '';
        timeSelect.replaceChildren(new Option('Elige primero un día disponible', ''));
        timeSelect.disabled = true;
        submitButton.disabled = true;
    };

    const renderCalendar = () => {
        const year = month.getFullYear();
        const monthIndex = month.getMonth();
        monthLabel.textContent = new Intl.DateTimeFormat('es-MX', {
            month: 'long',
            year: 'numeric',
        }).format(month);
        daysContainer.replaceChildren();

        const offset = new Date(year, monthIndex, 1).getDay();
        const count = new Date(year, monthIndex + 1, 0).getDate();
        for (let blank = 0; blank < offset; blank += 1) {
            const emptyCell = document.createElement('span');
            emptyCell.className = 'booking-calendar__empty';
            emptyCell.setAttribute('aria-hidden', 'true');
            daysContainer.append(emptyCell);
        }

        for (let day = 1; day <= count; day += 1) {
            const key = dateKey(year, monthIndex, day);
            const availability = availableDays[key];
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'booking-calendar__day';
            button.textContent = String(day);
            button.dataset.date = key;

            const dayDate = new Date(year, monthIndex, day);
            const isPast = dayDate < new Date(today.getFullYear(), today.getMonth(), today.getDate());
            const state = availability ? availability.estado : 'cerrado';
            button.classList.add(`is-${state}`);
            if (availability?.especial) {
                button.classList.add('has-special-hours');
                button.title = 'Horario especial';
            } else if (state === 'cerrado') {
                button.title = 'Sin servicio';
            } else if (state === 'lleno') {
                button.title = 'No hay horarios disponibles';
            } else {
                button.title = 'Hay horarios disponibles';
            }
            const canShowBookedHours = state === 'lleno' && (availability?.ocupadas || []).length > 0;
            button.disabled = isPast || (state !== 'disponible' && !canShowBookedHours);
            button.setAttribute('aria-label', `${dayDate.toLocaleDateString('es-MX')}: ${button.title}`);
            if (key === selectedDay) {
                button.classList.add('is-selected');
            }
            daysContainer.append(button);
        }

        previousButton.disabled = year === today.getFullYear() && monthIndex === today.getMonth();
    };

    const loadAvailability = async () => {
        requestNumber += 1;
        const activeRequest = requestNumber;
        availableDays = {};
        resetSelection();
        renderCalendar();

        if (!barber.value || !service.value) {
            message.textContent = 'Selecciona un barbero y un servicio para consultar su disponibilidad.';
            return;
        }

        message.textContent = 'Consultando disponibilidad...';
        const query = new URLSearchParams({
            barbero_id: barber.value,
            opcion: service.value,
            mes: `${month.getFullYear()}-${String(month.getMonth() + 1).padStart(2, '0')}`,
        });

        try {
            const response = await fetch(`${form.dataset.availabilityUrl}?${query}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const result = await response.json();
            if (!response.ok) {
                throw new Error(result.error || 'No se pudo consultar la disponibilidad.');
            }
            if (activeRequest !== requestNumber) {
                return;
            }
            availableDays = result.dias || {};
            const hasAvailableDay = Object.values(availableDays).some((day) => day.estado === 'disponible');
            message.textContent = hasAvailableDay
                ? 'Elige un día disponible. Los días cerrados y sin horarios están deshabilitados.'
                : 'No hay horarios disponibles para este barbero y servicio durante este mes.';
            renderCalendar();
        } catch (error) {
            if (activeRequest !== requestNumber) {
                return;
            }
            message.textContent = error instanceof Error
                ? error.message
                : 'No se pudo consultar la disponibilidad.';
        }
    };

    daysContainer.addEventListener('click', (event) => {
        const button = event.target.closest('[data-date]');
        if (!button || button.disabled) {
            return;
        }

        selectedDay = button.dataset.date;
        dateInput.value = selectedDay;
        const hours = availableDays[selectedDay]?.horas || [];
        const ocupadas = availableDays[selectedDay]?.ocupadas || [];
        timeSelect.replaceChildren(new Option(
            hours.length > 0 ? 'Selecciona una hora' : 'No hay horarios disponibles',
            ''
        ));
        hours.forEach((hour) => timeSelect.add(new Option(hour, hour)));
        timeSelect.disabled = hours.length === 0;
        submitButton.disabled = true;
        const avisoOcupadas = ocupadas.length > 0
            ? ` Horarios ya reservados: ${ocupadas.join(', ')}.`
            : '';
        message.textContent = (hours.length === 0
            ? 'No quedan horas libres para esta fecha.'
            : availableDays[selectedDay]?.especial
            ? 'Este día tiene un horario especial. Elige uno de los horarios disponibles.'
            : 'Elige uno de los horarios disponibles para este día.') + avisoOcupadas;
        renderCalendar();
    });

    timeSelect.addEventListener('change', () => {
        submitButton.disabled = !dateInput.value || !timeSelect.value;
    });
    barber.addEventListener('change', loadAvailability);
    service.addEventListener('change', loadAvailability);
    previousButton.addEventListener('click', () => {
        month = new Date(month.getFullYear(), month.getMonth() - 1, 1);
        loadAvailability();
    });
    nextButton.addEventListener('click', () => {
        month = new Date(month.getFullYear(), month.getMonth() + 1, 1);
        loadAvailability();
    });

    renderCalendar();
});

document.querySelectorAll('[data-schedule-type]').forEach((select) => {
    const form = select.closest('form');
    const fields = form?.querySelector('[data-schedule-hours]');
    const start = fields?.querySelector('[name="inicio"]');
    const end = fields?.querySelector('[name="fin"]');
    const submit = form?.querySelector('[data-schedule-submit]');
    if (!fields || !start || !end || !submit) {
        return;
    }

    const updateFields = () => {
        const showHours = select.value === 'horario';
        fields.hidden = !showHours;
        start.required = showHours;
        end.required = showHours;
        submit.textContent = showHours
            ? 'Guardar horario especial'
            : 'Marcar como día sin servicio';
    };
    select.addEventListener('change', updateFields);
    updateFields();
});

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm || '¿Confirmas esta acción?')) {
            event.preventDefault();
        }
    });
});

document.querySelectorAll('[data-print-report]').forEach((button) => {
    button.addEventListener('click', () => window.print());
});

document.querySelectorAll('[data-booking-check]').forEach((button) => {
    const form = button.closest('form');
    const message = form?.querySelector('[data-booking-check-message]');
    const barber = form?.querySelector('[data-booking-barber]');
    const service = form?.querySelector('[data-booking-service]');
    const date = form?.querySelector('[data-booking-date]');
    const time = form?.querySelector('[data-booking-time]');
    const csrf = form?.querySelector('[name="csrf_token"]');
    if (!form || !message || !barber || !service || !date || !time || !csrf) {
        return;
    }

    button.addEventListener('click', async () => {
        if (!barber.value || !service.value || !date.value || !time.value) {
            message.textContent = 'Selecciona un barbero, servicio, día y hora.';
            return;
        }

        button.disabled = true;
        message.textContent = 'Comprobando disponibilidad...';
        const parameters = new URLSearchParams({
            barbero_id: barber.value,
            opcion: service.value,
            fecha: date.value,
            hora_inicio: time.value,
            csrf_token: csrf.value,
        });

        try {
            const response = await fetch(`${form.action}/verificar-disponibilidad`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    Accept: 'application/json',
                },
                body: parameters,
            });
            const result = await response.json();
            if (!response.ok || typeof result.disponible !== 'boolean') {
                throw new Error(result.error || 'No se pudo verificar el horario.');
            }
            message.textContent = result.disponible
                ? 'Sí, el horario está disponible.'
                : 'No, el horario ya no está disponible.';
        } catch (error) {
            message.textContent = error instanceof Error
                ? error.message
                : 'No se pudo verificar el horario.';
        } finally {
            button.disabled = false;
        }
    });
});
