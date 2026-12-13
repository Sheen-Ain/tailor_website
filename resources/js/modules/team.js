import { ajax } from '../core/ajax.js';
import { t } from '../core/lang.js';
import { openModal, closeModal } from '../components/modal.js';
import { clearFieldErrors, showFieldErrors } from '../core/forms.js';
import { showToast } from '../components/toast.js';
import { visit } from '../core/router.js';

let searchTimer;
let searchVersion = 0;

async function loadTeam(page = 1) {
    const form = document.getElementById('team-filters');
    const results = document.getElementById('team-results');
    if (!form || !results) return;
    const version = ++searchVersion;
    const url = new URL(form.action);
    url.search = new URLSearchParams(new FormData(form)).toString();
    if (page > 1) url.searchParams.set('page', page);
    url.searchParams.set('list', '1');
    results.setAttribute('aria-busy', 'true');
    try {
        const html = await (await ajax(url.toString(), { loader: false })).text();
        if (!results.isConnected || version !== searchVersion) return;
        results.innerHTML = html;
        url.searchParams.delete('list');
        history.replaceState({}, '', url.pathname + url.search);
    } catch (error) {
        if (version === searchVersion && results.isConnected) showToast(t('something_wrong'), 'error');
    } finally {
        if (version === searchVersion) results.removeAttribute('aria-busy');
    }
}

document.addEventListener('input', (event) => {
    if (!event.target.matches('#team-filters input[name="q"]')) return;
    clearTimeout(searchTimer);
    searchVersion++;
    searchTimer = setTimeout(() => loadTeam(), 250);
});

document.addEventListener('change', (event) => {
    if (event.target.matches('#team-filters select')) {
        clearTimeout(searchTimer);
        loadTeam();
    }
});

document.addEventListener('submit', (event) => {
    if (event.target.id !== 'team-filters') return;
    event.preventDefault();
    clearTimeout(searchTimer);
    loadTeam();
});

document.addEventListener('click', async (event) => {
    if (event.target.closest('[data-nav]')?.closest('dialog')) closeModal();
    const page = event.target.closest('[data-team-page]');
    if (page) {
        event.preventDefault();
        clearTimeout(searchTimer);
        loadTeam(Number(new URL(page.href).searchParams.get('page')) || 1);
        return;
    }
    if (event.target.closest('[data-team-reset]')) {
        const form = document.getElementById('team-filters');
        form.elements.q.value = '';
        form.elements.status.value = 'all';
        form.elements.work.value = 'all';
        clearTimeout(searchTimer);
        loadTeam();
        return;
    }
    const button = event.target.closest('[data-team-open]');
    if (!button || button.disabled) return;
    event.preventDefault();
    button.disabled = true;
    try {
        openModal(await (await ajax(button.dataset.url)).text());
    } catch (error) {
        showToast(t('something_wrong'), 'error');
    } finally { button.disabled = false; }
});

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('[data-team-form]');
    if (!form) return;
    event.preventDefault();
    if (form.dataset.saving) return;
    form.dataset.saving = '1';
    const submit = form.querySelector('[type="submit"]');
    submit.disabled = true;
    clearFieldErrors(form);
    try {
        const body = new FormData(form);
        body.set('_method', form.dataset.method);
        const response = await ajax(form.action, { method: 'POST', body });
        const result = await response.json();
        delete form.dataset.saving;
        closeModal();
        showToast(result.message);
        if (result.master_updated) { location.reload(); return; }
        await visit(location.href, { push: false, preserveScroll: true });
    } catch (error) {
        if (error instanceof Response && error.status === 422) {
            const data = await error.json();
            showFieldErrors(form, data.errors || {});
            showToast(data.message || t('something_wrong'), 'error');
        } else showToast(t('something_wrong'), 'error');
    } finally {
        delete form.dataset.saving;
        submit.disabled = false;
    }
});

document.addEventListener('change', (event) => {
    const input = event.target.closest('[data-staff-photo]');
    if (!input) return;
    const field = input.closest('.staff-photo-field');
    const preview = field.querySelector('[data-photo-preview]');
    const file = input.files[0];
    preview.hidden = true;
    field.querySelector('.staff-avatar')?.removeAttribute('hidden');
    if (!file || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2097152) return;
    const reader = new FileReader();
    reader.onload = () => {
        if (!input.isConnected || input.files[0] !== file) return;
        preview.src = reader.result;
        preview.hidden = false;
        field.querySelector('.staff-avatar')?.setAttribute('hidden', '');
        const remove = field.querySelector('[name="remove_photo"]');
        if (remove) remove.checked = false;
    };
    reader.readAsDataURL(file);
});
