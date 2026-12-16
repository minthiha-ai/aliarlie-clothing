import { toast } from './ui';

const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export async function postCart(url, body) {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
        body: JSON.stringify(body),
    });

    if (response.status === 419) {
        throw new Error('This page expired. Please refresh it and try again.');
    }

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new Error(data.message ?? 'Something went wrong. Please try again.');
    }

    showCart(data);

    return data;
}

function showCart(data) {
    const focused = document.activeElement?.dataset.focusKey;
    const container = document.activeElement?.closest('[data-cart]');

    document.querySelectorAll('[data-cart-count]').forEach((element) => {
        element.textContent = data.cart_count;
        element.hidden = data.cart_count === 0;
    });
    document.querySelectorAll('[data-cart="drawer"]').forEach((element) => (element.innerHTML = data.sidebar_cart));
    document.querySelectorAll('[data-cart="page"]').forEach((element) => (element.innerHTML = data.cart_content));

    // The buttons were replaced, so put keyboard users back where they were.
    if (focused && container) {
        (container.querySelector(`[data-focus-key="${CSS.escape(focused)}"]:not(:disabled)`) ?? container).focus();
    }
}

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-cart-url]');

    if (!button || button.ariaBusy === 'true') {
        return;
    }

    // Not disabled, because that would drop keyboard focus.
    button.ariaBusy = 'true';

    try {
        const quantity = Number(button.dataset.quantity);
        const data = await postCart(button.dataset.cartUrl, {
            cart_key: button.dataset.cartKey,
            ...(quantity ? { quantity } : {}),
        });
        toast(data.message);
    } catch (error) {
        button.ariaBusy = 'false';
        toast(error.message, 'error');
    }
});
