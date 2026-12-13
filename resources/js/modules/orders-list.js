import { ajax } from '../core/ajax.js';
import { t } from '../core/lang.js';
import { clearFieldErrors, showFieldErrors } from '../core/forms.js';
import { visit } from '../core/router.js';
import { openModal, closeModal, confirmDialog } from '../components/modal.js';
import { showToast } from '../components/toast.js';

let searchTimer;

const searchTerm = () => document.getElementById('order-search')?.value.trim() ?? '';

// Reloads the current screen and keeps whatever is typed in the search box
function refresh() {
    const params = new URLSearchParams(location.search);
    const term = searchTerm();

    if (term) {
        params.set('q', term);
    } else {
        params.delete('q');
    }

    const query = params.toString();

    const url = `${location.pathname}${query ? `?${query}` : ''}`;
    history.replaceState({}, '', url);
    return visit(url, { push: false, preserveScroll: true });
}

async function loadOrders() {
    const input = document.getElementById('order-search');
    const list = document.getElementById('order-list');

    if (!input || !list) {
        return;
    }

    const value = input.value;
    const params = new URLSearchParams({ list: '1', q: value, tab: input.dataset.tab ?? 'active', filter: input.dataset.filter ?? 'all' });
    const response = await ajax(`${input.dataset.searchUrl}?${params}`, { loader: false });
    const html = await response.text();

    // Ignore this answer if he has typed something newer in the meantime
    if (input.isConnected && input.value === value) {
        list.innerHTML = html;
        params.delete('list');
        history.replaceState({}, '', `${input.dataset.searchUrl}?${params}`);
    }
}

async function failed(error) {
    const body = error instanceof Response && error.status === 422 ? await error.json() : null;

    showToast(body?.message ?? t('something_wrong'), 'error');
}

function markReceived() {
    const input = document.getElementById('payment-received');

    document.querySelectorAll('#payment-form [data-received]').forEach((button) => {
        button.classList.toggle('is-active', button.dataset.received === input.value);
    });
}

document.addEventListener('click', async (event) => {
    const move = event.target.closest('[data-order-advance], [data-order-revert]');

    if (move) {
        if (move.disabled) return;
        move.disabled = true;
        try {
            const response = await ajax(move.dataset.url, { method: 'POST' });

            showToast((await response.json()).message);
            await refresh();
        } catch (error) {
            await failed(error);
        } finally {
            move.disabled = false;
        }

        return;
    }

    const pay = event.target.closest('[data-order-pay]');

    if (pay) {
        try {
            const response = await ajax(pay.dataset.url);

            openModal(await response.text());
            document.getElementById('payment-received')?.select();
            markReceived();
        } catch (error) {
            await failed(error);
        }

        return;
    }

    const quick = event.target.closest('#payment-form [data-received]');

    if (quick) {
        document.getElementById('payment-received').value = quick.dataset.received;
        markReceived();
        return;
    }

    const remove = event.target.closest('[data-order-delete]');

    if (!remove) {
        return;
    }

    if (!(await confirmDialog(remove.dataset.confirm))) {
        return;
    }

    try {
        const response = await ajax(remove.dataset.url, { method: 'DELETE' });

        showToast((await response.json()).message);
        await refresh();
    } catch (error) {
        await failed(error);
    }
});

document.addEventListener('input', (event) => {
    if (event.target.matches('#order-search')) {
        document.querySelectorAll('[data-order-filter]').forEach((link) => {
            const url = new URL(link.href);
            url.searchParams.set('q', event.target.value);
            link.href = url.toString();
        });
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadOrders().catch(() => {}), 250);
        return;
    }

    if (event.target.matches('#payment-received')) {
        event.target.value = event.target.value.replace(/\D/g, '');
        markReceived();
    }
});

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('#payment-form');

    if (!form) {
        return;
    }

    event.preventDefault();
    if (form.dataset.saving) return;
    form.dataset.saving = '1';
    const submit = form.querySelector('[type="submit"]');
    submit.disabled = true;
    clearFieldErrors(form);

    try {
        const response = await ajax(form.action, {
            method: 'POST',
            body: { received: document.getElementById('payment-received').value },
        });

        delete form.dataset.saving;
        closeModal();
        showToast((await response.json()).message);
        await refresh();
    } catch (error) {
        if (error instanceof Response && error.status === 422) {
            const body = await error.json();

            if (body.errors) {
                showFieldErrors(form, body.errors);
                return;
            }
        }

        await failed(error);
    } finally {
        delete form.dataset.saving;
        submit.disabled = false;
    }
});
