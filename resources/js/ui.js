const TOAST_DURATION = 6000;

export function toast(message, type = 'info') {
    const region = document.querySelector('[data-toasts]');
    const template = document.querySelector('#toast-template');

    if (!region || !template || !message) {
        return;
    }

    const element = template.content.firstElementChild.cloneNode(true);
    element.querySelector('[data-toast-text]').textContent = message;
    element.dataset.type = type;
    region.append(element);
    dismissLater(element);
}

function dismissLater(element) {
    // Errors stay until they are closed, so nobody misses why something failed.
    if (element.dataset.type !== 'error') {
        setTimeout(() => element.remove(), TOAST_DURATION);
    }
}

document.querySelectorAll('[data-toast]').forEach(dismissLater);

document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-open]');

    if (opener) {
        const dialog = document.getElementById(opener.dataset.open);

        if (dialog) {
            event.preventDefault();
            opener.closest('dialog')?.close();
            dialog.showModal();
        }
    }

    if (event.target.closest('[data-close]') || event.target.matches('dialog')) {
        event.target.closest('dialog')?.close();
    }

    event.target.closest('[data-toast-close]')?.closest('[data-toast]')?.remove();
});
