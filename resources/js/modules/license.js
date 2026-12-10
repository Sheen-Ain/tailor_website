import { ajax } from '../core/ajax.js';
import { clearFieldErrors, showFieldErrors } from '../core/forms.js';

document.addEventListener('focusin', (event) => {
    if (event.target.matches('[data-select-on-focus]')) {
        event.target.select();
    }
});

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('#license-form');

    if (!form) {
        return;
    }

    event.preventDefault();
    clearFieldErrors(form);

    try {
        const response = await ajax(form.action, {
            method: 'POST',
            body: { key: form.elements.key.value },
        });

        window.location.href = (await response.json()).redirect;
    } catch (error) {
        if (error instanceof Response && error.status === 422) {
            showFieldErrors(form, (await error.json()).errors);
        } else {
            form.querySelector('[data-error-for="key"]').textContent = 'Something went wrong. Please try again.';
        }
    }
});