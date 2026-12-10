import { ajax } from '../core/ajax.js';
import { t } from '../core/lang.js';
import { clearFieldErrors, showFieldErrors } from '../core/forms.js';
import { visit } from '../core/router.js';
import { openModal } from '../components/modal.js';
import { showToast } from '../components/toast.js';

let state = { step: 1, customer: null, measured: false, saving: false, editing: false };
let searchTimer;

const root = () => document.getElementById('order-flow');
const q = (selector) => root().querySelector(selector);
const qa = (selector) => [...root().querySelectorAll(selector)];

const number = (value) => {
    const digits = String(value ?? '').replace(/\D/g, '');

    return digits === '' ? null : parseInt(digits, 10);
};

const money = (amount) => `${amount.toLocaleString('en-US')} ${root().dataset.currency}`;

function isoDate(daysFromToday) {
    const date = new Date();
    const pad = (n) => String(n).padStart(2, '0');

    date.setDate(date.getDate() + daysFromToday);

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

function selectedItems() {
    return qa('.garment-card')
        .filter((card) => card.querySelector('.garment-card__check').checked)
        .map((card) => ({
            garment: card.dataset.garment,
            name: card.dataset.name,
            quantity: number(card.querySelector('[data-field="quantity"]').value),
            price: number(card.querySelector('[data-field="price"]').value),
        }));
}

function itemsValid() {
    const items = selectedItems();

    return (
        items.length > 0 &&
        items.every((i) => i.quantity >= 1 && i.quantity <= 50 && i.price !== null)
    );
}

const total = () => selectedItems().reduce((sum, i) => sum + (i.quantity ?? 0) * (i.price ?? 0), 0);

function addRow(list, label, value, className = '') {
    const row = document.createElement('div');
    const term = document.createElement('dt');
    const detail = document.createElement('dd');

    row.className = `order-summary__row ${className}`.trim();
    term.textContent = label;
    detail.textContent = value;
    row.append(term, detail);
    list.append(row);
}

function renderSummary() {
    const summary = q('#order-summary');
    const advance = number(q('#order-advance').value) ?? 0;
    const sum = total();

    summary.innerHTML = '';

    selectedItems().forEach((item) => {
        addRow(summary, `${item.name} × ${item.quantity}`, money((item.quantity ?? 0) * (item.price ?? 0)));
    });

    addRow(summary, t('order_total'), money(sum), 'order-summary__total');
    addRow(summary, t('order_advance'), money(advance));
    addRow(summary, t('order_balance'), money(sum - advance), 'order-summary__balance');
}

function markQuickPicks() {
    const date = q('#order-date').value;
    const advance = number(q('#order-advance').value) ?? 0;

    qa('[data-days]').forEach((button) => {
        button.classList.toggle('is-active', isoDate(Number(button.dataset.days)) === date);
    });

    qa('[data-advance]').forEach((button) => {
        const amount = Number(button.dataset.advance);

        button.classList.toggle('is-active', amount === advance);
        button.disabled = amount > total();
    });
}

function refresh() {
    const next = q('[data-wizard-next]');

    if (state.step === 2) {
        next.disabled = !itemsValid();
    }

    if (state.step === 3) {
        next.disabled = !state.measured;
    }

    if (state.step === 4) {
        renderSummary();
        markQuickPicks();
    }
}

function showStep(step) {
    state.step = step;

    qa('.wizard__panel').forEach((panel) => {
        panel.hidden = Number(panel.dataset.step) !== step;
    });

    qa('[data-step-tab]').forEach((tab) => {
        const number = Number(tab.dataset.stepTab);

        tab.classList.toggle('is-current', number === step);
        tab.classList.toggle('is-done', number < step);
    });

    q('[data-wizard-back]').hidden = step === 1;
    q('[data-wizard-next]').hidden = step === 1 || step === 4;
    q('[data-wizard-save]').hidden = step !== 4;
    q('#order-who').hidden = state.customer === null;

    refresh();
    window.scrollTo(0, 0);
}

async function loadCustomers() {
    const input = q('#order-customer-search');
    const value = input.value;
    const response = await ajax(`${root().dataset.customersUrl}?q=${encodeURIComponent(value)}`, {
        loader: false,
    });
    const html = await response.text();

    if (root() && input.value === value) {
        q('#order-customer-list').innerHTML = html;
    }
}

function pickCustomer(id, name) {
    state.customer = { id, name };
    state.measured = false;
    q('#order-who-name').textContent = name;
    showStep(2);
}

function updateMeasured() {
    const grid = q('#order-measurements [data-missing]');

    state.measured = grid !== null && grid.dataset.missing === '0';
    refresh();
}

async function loadMeasurements() {
    const params = new URLSearchParams({ customer: state.customer.id });

    selectedItems().forEach((item) => params.append('items[]', item.garment));

    const response = await ajax(`${root().dataset.measureUrl}?${params}`);
    const html = await response.text();

    if (root()) {
        q('#order-measurements').innerHTML = html;
        updateMeasured();
    }
}

async function goNext() {
    const next = Math.min(4, state.step + 1);

    if (next === 3) {
        state.measured = false;
        q('#order-measurements').innerHTML = '';
    }

    showStep(next);

    if (next === 3) {
        try {
            await loadMeasurements();
        } catch (error) {
            showToast(t('something_wrong'), 'error');
        }
    }
}

function handleErrors(errors) {
    const merged = {};

    Object.entries(errors).forEach(([key, messages]) => {
        const field = key.startsWith('items.') ? 'items' : key;

        merged[field] ??= messages;
    });

    showFieldErrors(root(), merged);

    const stepFor = { customer_id: 1, items: 2 };
    const target = stepFor[Object.keys(merged)[0]];

    if (target && target !== state.step) {
        showStep(target);
    }
}

async function resetFlow() {
    const url = root().dataset.afterSaveUrl || root().dataset.resetUrl;

    history.replaceState({}, '', url);
    await visit(url, { push: false });
}

async function save() {
    if (state.saving) {
        return;
    }

    state.saving = true;
    clearFieldErrors(root());

    const body = {
        customer_id: state.customer.id,
        items: selectedItems().map(({ garment, quantity, price }) => ({ garment, quantity, price })),
        delivery_date: q('#order-date').value,
        note: q('#order-note').value,
    };

    if (!state.editing) {
        body.advance = number(q('#order-advance').value) ?? 0;
    }

    try {
        const response = await ajax(root().dataset.storeUrl, {
            method: root().dataset.saveMethod || 'POST',
            body,
        });
        const result = await response.json();

        // The order is already saved, so a receipt problem must not look like a failed save
        let receiptHtml = '';

        try {
            receiptHtml = await (await ajax(result.receipt_url)).text();
        } catch (error) {
            receiptHtml = '';
        }

        showToast(result.message);
        await resetFlow();

        if (receiptHtml) {
            openModal(receiptHtml);
        }
    } catch (error) {
        if (error instanceof Response && error.status === 422) {
            handleErrors((await error.json()).errors);
        } else {
            showToast(t('something_wrong'), 'error');
        }
    } finally {
        state.saving = false;
    }
}

function initFlow() {
    const el = root();

    if (!el) {
        return;
    }

    state = {
        step: 1,
        customer: null,
        measured: false,
        saving: false,
        editing: el.dataset.editing === '1',
    };
    q('#order-date').min = isoDate(0);
    loadCustomers().catch(() => {});

    if (el.dataset.customerId) {
        pickCustomer(Number(el.dataset.customerId), el.dataset.customerName);
    } else {
        showStep(1);
    }
}

document.addEventListener('click', async (event) => {
    if (!root()) {
        return;
    }

    const pick = event.target.closest('[data-pick-customer]');

    if (pick) {
        if (state.editing && state.customer) {
            return;
        }

        pickCustomer(Number(pick.dataset.id), pick.dataset.name);
        return;
    }

    if (event.target.closest('[data-order-new-customer]')) {
        const response = await ajax(root().dataset.customerCreateUrl);

        openModal(await response.text());
        document.getElementById('customer-name')?.focus();
        return;
    }

    if (event.target.closest('[data-order-change-customer]')) {
        showStep(1);
        return;
    }

    if (event.target.closest('[data-wizard-back]')) {
        showStep(Math.max(1, state.step - 1));
        return;
    }

    if (event.target.closest('[data-wizard-next]')) {
        await goNext();
        return;
    }

    if (event.target.closest('[data-wizard-save]')) {
        await save();
        return;
    }

    const qty = event.target.closest('[data-qty]');

    if (qty) {
        const input = qty.closest('.qty').querySelector('input');
        const value = (number(input.value) ?? 1) + Number(qty.dataset.qty);

        input.value = String(Math.min(50, Math.max(1, value)));
        refresh();
        return;
    }

    const days = event.target.closest('[data-days]');

    if (days) {
        q('#order-date').value = isoDate(Number(days.dataset.days));
        refresh();
        return;
    }

    const advance = event.target.closest('[data-advance]');

    if (advance) {
        q('#order-advance').value = advance.dataset.advance;
        refresh();
    }
});

document.addEventListener('input', (event) => {
    if (!root()) {
        return;
    }

    const target = event.target;

    if (target.matches('#order-customer-search')) {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadCustomers().catch(() => {}), 250);
        return;
    }

    if (target.matches('.garment-card [data-field], #order-advance')) {
        target.value = target.value.replace(/\D/g, '');
        refresh();
        return;
    }

    if (target.matches('#order-date')) {
        refresh();
    }
});

document.addEventListener('change', (event) => {
    if (!root()) {
        return;
    }

    if (event.target.matches('.garment-card__check')) {
        const price = event.target.closest('.garment-card').querySelector('[data-field="price"]');

        if (event.target.checked && price.value === '') {
            price.focus();
        }
    }

    refresh();
});

document.addEventListener('customer:saved', (event) => {
    const customer = event.detail;

    if (root() && customer?.id && !state.editing) {
        pickCustomer(customer.id, customer.name);
    }
});

document.addEventListener('measurements:saved', () => {
    if (root()) {
        loadMeasurements().catch(() => {});
    }
});

document.addEventListener('page:loaded', initFlow);

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initFlow);
} else {
    initFlow();
}
