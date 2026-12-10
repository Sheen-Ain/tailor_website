import { ajax } from './ajax.js';
import { markActive } from './router.js';
import { showLoader, hideLoader } from '../components/loader.js';

export function initLanguage() {
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-locale]');

        if (!button) {
            return;
        }

        showLoader();

        try {
            await ajax('/locale', {
                method: 'POST',
                body: { locale: button.dataset.locale },
                loader: false,
            });

            // Fetch the current page in the new language and swap it in, with no reload
            const response = await fetch(location.href, { credentials: 'same-origin' });
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const root = document.documentElement;

            root.lang = doc.documentElement.lang;
            root.dir = doc.documentElement.dir;
            root.dataset.app = doc.documentElement.dataset.app;
            document.title = doc.title;
            document.body.innerHTML = doc.body.innerHTML;

            markActive(location.href);
        document.dispatchEvent(new CustomEvent('page:loaded', { detail: { url: location.href } }));
        } finally {
            hideLoader();
        }
    });
}