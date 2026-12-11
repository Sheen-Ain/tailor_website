import { ajax } from '../core/ajax.js';
import { t } from '../core/lang.js';
import { clearFieldErrors, showFieldErrors } from '../core/forms.js';
import { visit } from '../core/router.js';
import { openModal, closeModal } from '../components/modal.js';
import { showToast } from '../components/toast.js';

document.addEventListener('click', async (event) => {
    const card = event.target.closest('[data-measure-edit]');

    if (card) {
        const wizard = card.closest('#order-flow');
        try {
            const response = await ajax(card.dataset.url);
            const html = await response.text();
            if (!card.isConnected) return;
            openModal(html, { preserve: Boolean(wizard?.closest('dialog')) });
            document.querySelector('#measurement-form .stepper__input')?.focus();
        } catch (error) {
            showToast(t('something_wrong'), 'error');
        }
        return;
    }

    const button = event.target.closest('.stepper__button');

    if (button) {
        const input = button.closest('.stepper').querySelector('.stepper__input');
        const current = parseInt(input.value, 10);
        const next = Number.isNaN(current)
            ? Number(input.dataset.start) || 20
            : current + Number(button.dataset.step);

        input.value = String(Math.min(200, Math.max(1, next)));
    }
});

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('#measurement-form');

    if (!form) {
        return;
    }

    event.preventDefault();
    if (form.dataset.saving === '1') return;
    form.dataset.saving = '1';
    clearFieldErrors(form);

    try {
        const response = await ajax(form.action, {
            method: form.dataset.method,
            body: Object.fromEntries(new FormData(form)),
        });
        const result = await response.json();

        delete form.dataset.saving;
        closeModal();
        showToast(result.message);
        if (document.getElementById('order-flow')) {
            document.dispatchEvent(new CustomEvent('measurements:saved'));
        } else {
            await visit(location.href, { push: false });
        }
    } catch (error) {
        if (error instanceof Response && error.status === 422) {
            showFieldErrors(form, (await error.json()).errors);
        } else {
            showToast(t('something_wrong'), 'error');
        }
    } finally {
        delete form.dataset.saving;
    }
});

document.addEventListener('input', (event) => {
    if (event.target.matches('.stepper__input')) {
        event.target.value = event.target.value.replace(/\D/g, '');
    }
});
