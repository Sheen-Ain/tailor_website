import { t } from '../core/lang.js';

const dialog = () => document.getElementById('modal');
const body = () => document.getElementById('modal-body');

export function openModal(html) {
    body().innerHTML = html;

    if (!dialog().open) {
        dialog().showModal();
    }
}

export function closeModal() {
    dialog().close();
}

// Shows a Yes / No question. Resolves to true for Yes, false for No or closing.
export function confirmDialog(message) {
    const el = dialog();

    body().innerHTML = `
        <p class="modal__message"></p>
        <div class="button-row modal__actions">
            <button type="button" class="button button--secondary" data-answer="no"></button>
            <button type="button" class="button button--danger" data-answer="yes"></button>
        </div>`;

    body().querySelector('.modal__message').textContent = message;
    body().querySelector('[data-answer="no"]').textContent = t('no');
    body().querySelector('[data-answer="yes"]').textContent = t('yes');

    return new Promise((resolve) => {
        const finish = (answer) => {
            el.removeEventListener('click', onClick);
            el.removeEventListener('close', onClose);
            closeModal();
            resolve(answer);
        };

        const onClick = (event) => {
            const button = event.target.closest('[data-answer]');

            if (button) {
                finish(button.dataset.answer === 'yes');
            } else if (event.target === el) {
                finish(false);
            }
        };

        const onClose = () => finish(false);

        el.addEventListener('click', onClick);
        el.addEventListener('close', onClose);
        el.showModal();
    });
}

export function initModal() {
    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-modal-close]') || event.target === dialog()) {
            closeModal();
        }
    });
}