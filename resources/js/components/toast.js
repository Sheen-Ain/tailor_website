export function showToast(message, type = 'success', duration = 3500) {
    const container = document.getElementById('toasts');
    const toast = document.createElement('div');

    toast.className = `toast toast--${type}`;
    toast.textContent = message;
    container.appendChild(toast);

    setTimeout(() => toast.classList.add('is-leaving'), duration);
    setTimeout(() => toast.remove(), duration + 400);
}