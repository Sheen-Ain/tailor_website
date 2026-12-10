import { ajax } from '../core/ajax.js';
import { confirmDialog } from '../components/modal.js';
import { clearFieldErrors, showFieldErrors } from '../core/forms.js';
import { t } from '../core/lang.js';

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('#restore-form');
    if (!form) return;
    event.preventDefault();
    if (form.dataset.busy) return;
    form.dataset.busy = '1';
    const button = form.querySelector('[type="submit"]');
    button.disabled = true;
    const result = form.querySelector('#restore-result');
    clearFieldErrors(form);
    result.textContent = '';
    try {
        const body = new FormData(form);
        if (!(await confirmDialog(form.dataset.confirm))) return;
        body.append('confirmed', '1');
        const response = await ajax(form.action, { method: 'POST', body });
        result.textContent = (await response.json()).message;
        form.reset();
    } catch (error) {
        const details = error instanceof Response ? await error.json().catch(() => null) : null;
        if (details?.errors) showFieldErrors(form, details.errors);
        result.textContent = details?.message ?? t('something_wrong');
    } finally {
        delete form.dataset.busy;
        button.disabled = false;
    }
});
