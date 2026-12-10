import { ajax } from './ajax.js';

export function markActive(url) {
    const path = new URL(url, location.origin).pathname;

    document.querySelectorAll('.sidebar__link').forEach((link) => {
        const linkPath = new URL(link.href, location.origin).pathname;
        const isActive = linkPath === path || (linkPath !== '/' && path.startsWith(`${linkPath}/`));

        link.classList.toggle('is-active', isActive);
    });
}

export async function visit(url, { push = true, preserveScroll = false } = {}) {
    const scrollY = window.scrollY;
    const content = document.getElementById('content');
    content.classList.add('is-loading');

    try {
        const response = await ajax(url);
        const html = await response.text();
        const title = decodeURIComponent(response.headers.get('X-Page-Title') ?? '');

        content.innerHTML = html;

        if (title) {
            document.title = `${title} · ${document.documentElement.dataset.app}`;
        }

        if (push) {
            history.pushState({}, '', url);
        }

        markActive(url);
        window.scrollTo(0, preserveScroll ? scrollY : 0);
        document.dispatchEvent(new CustomEvent('page:loaded', { detail: { url } }));
    } catch (error) {
        content.innerHTML = `<p>${content.dataset.error}</p>`;
    } finally {
        content.classList.remove('is-loading');
    }
}

export function initRouter() {
    document.addEventListener('click', (event) => {
        const link = event.target.closest('[data-nav]');

        if (!link || event.ctrlKey || event.metaKey) {
            return;
        }

        event.preventDefault();
        visit(link.getAttribute('href'));
    });

    window.addEventListener('popstate', () => visit(location.href, { push: false }));

    markActive(location.href);
}
