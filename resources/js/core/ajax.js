import { showLoader, hideLoader } from '../components/loader.js';

const csrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export async function ajax(url, { method = 'GET', body = null, loader = true } = {}) {
    const headers = {
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrfToken(),
        Accept: 'text/html, application/json',
    };

    const options = { method, headers, credentials: 'same-origin' };

    if (body !== null) {
        headers.Accept = 'application/json';
        if (body instanceof FormData) {
            options.body = body;
        } else {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }
    }

    if (loader) {
        showLoader();
    }

    try {
        const response = await fetch(url, options);

        if (response.status === 401) {
            const data = await response.clone().json().catch(() => ({}));
            location.assign(data.login_url || '/login');
            throw response;
        }

        if (!response.ok) {
            throw response;
        }

        return response;
    } finally {
        if (loader) {
            hideLoader();
        }
    }
}
