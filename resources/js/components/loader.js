let active = 0;

const element = () => document.getElementById('loader');

export function showLoader() {
    active += 1;

    const loader = element();

    if (loader && !loader.matches(':popover-open')) {
        loader.showPopover();
    }
}

export function hideLoader() {
    active = Math.max(0, active - 1);

    const loader = element();

    if (active === 0 && loader?.matches(':popover-open')) {
        loader.hidePopover();
    }
}