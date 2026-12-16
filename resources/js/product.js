import { postCart } from './cart';
import { flyToCart } from './motion';

const form = document.querySelector('[data-product-form]');

if (form) {
    const variants = JSON.parse(document.querySelector('#product-variants').textContent);
    const buttons = document.querySelectorAll('[data-add-button]');
    const problem = form.querySelector('[data-problem]');
    const stockNote = form.querySelector('[data-stock-note]');
    const quantity = form.elements.quantity;
    const picked = (name) => form.querySelector(`[name="${name}"]:checked`)?.value;
    const current = () => variants.find(({ color, size }) => color === picked('color') && size === picked('size'));
    const money = (amount) => `MMK ${Math.round(amount).toLocaleString('en-US')}`;

    const say = (message) => {
        problem.textContent = message;
        problem.hidden = !message;
    };

    const refresh = () => {
        const color = picked('color');
        const variant = current();

        form.querySelectorAll('[name="size"]').forEach((input) => {
            const match = variants.find((item) => item.size === input.value && (!color || item.color === color) && item.max > 0);
            input.closest('.option').classList.toggle('is-out', !match);
            input.setAttribute('aria-describedby', match ? '' : 'sold-out-label');
        });

        form.elements.variant_id.value = variant?.id ?? '';
        document.querySelectorAll('[data-price]').forEach((element) => {
            if (variant) {
                element.textContent = money(variant.price);
            }
        });

        const soldOut = variant?.max === 0 || (picked('size') && color && !variant);
        stockNote.textContent = variant?.low ? `Only ${variant.max} left` : '';
        quantity.max = variant?.max || 10;
        quantity.value = Math.min(quantity.value, quantity.max);
        say(soldOut ? 'This size is sold out in this colour. Please pick another.' : '');
        buttons.forEach((button) => (button.disabled = Boolean(soldOut)));
    };

    form.addEventListener('change', refresh);

    form.addEventListener('click', (event) => {
        const step = event.target.closest('[data-step]');

        if (step) {
            const next = Number(quantity.value) + Number(step.dataset.step);
            quantity.value = Math.min(Math.max(next, 1), Number(quantity.max));
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const missing = ['color', 'size'].find((name) => form.querySelector(`[name="${name}"]`) && !picked(name));

        if (missing) {
            say(missing === 'size' ? 'Please choose a size.' : 'Please choose a colour.');
            form.querySelector(`[name="${missing}"]`).focus();
            form.querySelector('[data-options]').scrollIntoView({ block: 'center' });
            return;
        }

        buttons.forEach((button) => (button.disabled = true));

        try {
            await postCart(form.action, {
                product_id: form.elements.product_id.value,
                variant_id: form.elements.variant_id.value,
                quantity: quantity.value,
            });
            say('');
            await flyToCart(document.querySelector('[data-gallery] img'));
            document.getElementById('cart-drawer').showModal();
        } catch (error) {
            say(error.message);
        } finally {
            buttons.forEach((button) => (button.disabled = false));
        }
    });

    refresh();

    const bar = document.querySelector('[data-buy-bar]');

    if (bar) {
        const main = form.querySelector('[data-add-button]');
        // The margin keeps a button hidden behind the sticky header from counting as visible.
        new IntersectionObserver(
            ([entry]) => {
                const isFullyVisible = entry.intersectionRatio >= 0.95;
                bar.toggleAttribute('data-visible', !isFullyVisible);
                bar.inert = isFullyVisible;
            },
            { rootMargin: '-64px 0px 0px 0px', threshold: 0.95 },
        ).observe(main);
    }
}

const gallery = document.querySelector('[data-gallery]');

if (gallery) {
    const position = document.querySelector('[data-gallery-position]');

    gallery.addEventListener(
        'scroll',
        () => {
            const page = Math.round(gallery.scrollLeft / gallery.clientWidth) + 1;
            position.textContent = page;
        },
        { passive: true },
    );

    gallery.addEventListener('click', (event) => {
        const photo = event.target.closest('[data-zoom]');

        if (photo) {
            event.preventDefault();
            const dialog = document.getElementById('photo-viewer');
            dialog.querySelector('img').src = photo.href;
            dialog.showModal();
        }
    });
}
