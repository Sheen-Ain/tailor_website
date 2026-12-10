import { visit } from '../core/router.js';

document.addEventListener('submit', (event) => {
    const form = event.target.closest('[data-home-search]');
    if (!form) return;
    event.preventDefault();
    const params = new URLSearchParams(new FormData(form));
    visit(`${form.action}?${params}`);
});
