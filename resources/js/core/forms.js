export function clearFieldErrors(form) {
    form.querySelectorAll('[data-error-for]').forEach((el) => {
        el.textContent = '';
    });

    form.querySelectorAll('.is-invalid').forEach((el) => {
        el.classList.remove('is-invalid');
    });
}

export function showFieldErrors(form, errors) {
    Object.entries(errors).forEach(([field, messages]) => {
        const holder = form.querySelector(`[data-error-for="${field}"]`);
        const input = form.querySelector(`[name="${field}"]`);

        if (holder) {
            holder.textContent = messages[0];
        }

        if (input) {
            input.classList.add('is-invalid');
        }
    });

    form.querySelector('.is-invalid')?.focus();
}