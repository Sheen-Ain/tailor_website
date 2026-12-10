import { ajax } from '../core/ajax.js';
import { t } from '../core/lang.js';
import { clearFieldErrors, showFieldErrors } from '../core/forms.js';
import { openModal, closeModal, confirmDialog } from '../components/modal.js';
import { showToast } from '../components/toast.js';

let searchTimer;

async function loadList() {
    const input = document.getElementById('customer-search');
    const list = document.getElementById('customer-list');

    if (!input || !list) {
        return;
    }

    const value = input.value;
    const response = await ajax(`${input.dataset.searchUrl}?q=${encodeURIComponent(value)}`, {
        loader: false,
    });
    const html = await response.text();

    // Ignore this answer if he has typed something newer in the meantime
    if (input.value === value) {
        list.innerHTML = html;
    }
}

async function openForm(url) {
    const response = await ajax(url);

    openModal(await response.text());
    document.getElementById('customer-name')?.focus();
}

document.addEventListener('input', (event) => {
    if (!event.target.closest('#customer-search')) {
        return;
    }

    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => loadList().catch(() => {}), 250);
});

document.addEventListener('click', async (event) => {
    const opener = event.target.closest('[data-customer-add], [data-customer-edit]');

    if (opener) {
        await openForm(opener.dataset.url);
        return;
    }

    const remover = event.target.closest('[data-customer-delete]');

    if (!remover) {
        return;
    }

    if (!(await confirmDialog(remover.dataset.confirm))) {
        return;
    }

    try {
        const response = await ajax(remover.dataset.url, { method: 'DELETE' });

        showToast((await response.json()).message);
        await loadList();
    } catch (error) {
        const body = error instanceof Response && error.status === 422 ? await error.json() : null;

        showToast(body?.message ?? t('something_wrong'), 'error');
    }
});

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('#customer-form');

    if (!form) {
        return;
    }

    event.preventDefault();
    clearFieldErrors(form);

    try {
        const response = await ajax(form.action, {
            method: form.dataset.method,
            body: Object.fromEntries(new FormData(form)),
        });
        const result = await response.json();

        closeModal();
        showToast(result.message);
        document.dispatchEvent(new CustomEvent('customer:saved', { detail: result.customer }));
        await loadList();
    } catch (error) {
        if (error instanceof Response && error.status === 422) {
            showFieldErrors(form, (await error.json()).errors);
        } else {
            showToast(t('something_wrong'), 'error');
        }
    }
});