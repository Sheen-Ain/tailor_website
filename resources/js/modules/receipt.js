import { ajax } from '../core/ajax.js';
import { t } from '../core/lang.js';
import { openModal } from '../components/modal.js';
import { showToast } from '../components/toast.js';

// Also used later by the Orders list, to open an old receipt again
export async function openReceipt(url) {
    const response = await ajax(url);

    openModal(await response.text());
}

document.addEventListener('click', async (event) => {
    if (event.target.closest('[data-receipt-print]')) {
        window.print();
        return;
    }

    const opener = event.target.closest('[data-receipt-open]');

    if (!opener) {
        return;
    }

    try {
        await openReceipt(opener.dataset.url);
    } catch (error) {
        showToast(t('something_wrong'), 'error');
    }
});