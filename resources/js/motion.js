import { animate, inView, scroll, stagger } from 'motion';

const EASE = [0.16, 1, 0.3, 1];

/** True when the visitor has not asked for less motion (set in the layout's head). */
export const hasMotion = () => document.documentElement.classList.contains('motion');

/** Splits a title into letters once. Myanmar letters join up, so those titles move as one piece. */
function letters(title) {
    if (!title.dataset.split) {
        const text = title.textContent.trim();
        title.dataset.split = 'true';

        if (/^[\x20-\x7E‘-”]+$/.test(text)) {
            const words = text.split(/\s+/).map((word) => {
                const element = document.createElement('span');
                element.className = 'inline-block whitespace-nowrap';
                element.append(
                    ...[...word].map((letter) => {
                        const span = document.createElement('span');
                        span.className = 'inline-block';
                        span.dataset.letter = '';
                        span.textContent = letter;

                        return span;
                    }),
                );

                return element;
            });
            const visual = document.createElement('span');
            visual.ariaHidden = 'true';
            visual.append(...words.flatMap((word, index) => (index ? [' ', word] : [word])));
            const spoken = document.createElement('span');
            spoken.className = 'sr-only';
            spoken.textContent = text;
            title.replaceChildren(spoken, visual);
        }
    }

    const parts = title.querySelectorAll('[data-letter]');

    return parts.length ? [...parts] : [title];
}

export function showTitle(title) {
    if (!title || !hasMotion()) {
        return;
    }

    const parts = letters(title);
    animate(
        parts,
        { opacity: [0, 1], transform: ['translateY(0.7em) rotate(8deg)', 'translateY(0em) rotate(0deg)'] },
        { duration: 0.8, ease: EASE, delay: stagger(Math.min(0.035, 0.5 / parts.length)) },
    );
}

/** The product photo drops into the bag, then the count bumps. */
export function flyToCart(photo) {
    const bag = [...document.querySelectorAll('header [data-open="cart-drawer"]')][0];

    if (!photo || !bag || !hasMotion()) {
        return Promise.resolve();
    }

    const from = photo.getBoundingClientRect();
    const to = bag.getBoundingClientRect();
    const isOnScreen = from.bottom > 80 && from.top < innerHeight;
    const size = Math.min(from.width, 220);
    const copy = photo.cloneNode();
    const startX = isOnScreen ? from.left + from.width / 2 - size / 2 : innerWidth / 2 - size / 2;
    const startY = isOnScreen ? Math.max(from.top, 80) + 40 : innerHeight - size - 80;
    copy.removeAttribute('loading');
    copy.alt = '';
    copy.className = 'pointer-events-none fixed top-0 left-0 z-50 object-cover';
    copy.style.width = copy.style.height = `${size}px`;
    document.body.append(copy);

    const place = (x, y, scale, turn) => `translate(${x}px, ${y}px) scale(${scale}) rotate(${turn}deg)`;
    const endX = to.left + to.width / 2 - size / 2;
    const endY = to.top + to.height / 2 - size / 2;

    return animate(
        copy,
        {
            transform: [
                place(startX, startY, 1, 0),
                place(startX + (endX - startX) * 0.35, Math.min(startY, endY) + Math.abs(startY - endY) * 0.45, 0.7, -8),
                place(endX, endY, 0.06, 14),
            ],
            opacity: [1, 1, 0.6],
        },
        { duration: 0.75, ease: [0.5, 0, 0.2, 1] },
    ).finished.finally(() => {
        copy.remove();
        animate(bag, { scale: [1, 1.35, 1] }, { duration: 0.4, ease: EASE });
    });
}

/** Only things below the first screen are hidden, so nothing flashes or stays missing. */
const isBelowFold = (element) => element.getBoundingClientRect().top > innerHeight * 0.95;

function unveilPhotos(root) {
    root.querySelectorAll('[data-unveil]').forEach((frame) => {
        if (!isBelowFold(frame)) {
            return;
        }

        const photo = frame.querySelector('img');
        const column = [...(frame.closest('[data-cards]')?.children ?? [])].findIndex((card) => card.contains(frame));
        const delay = (Math.max(column, 0) % (innerWidth >= 1024 ? 4 : 2)) * 0.09;
        frame.style.clipPath = 'inset(100% 0 0 0)';
        // The clipped box never counts as visible, so its parent is watched.
        inView(
            frame.parentElement,
            () => {
                animate(frame, { clipPath: ['inset(100% 0 0 0)', 'inset(0% 0 0 0)'] }, { duration: 1.1, ease: EASE, delay }).finished.then(() => {
                    frame.style.clipPath = '';
                });

                if (photo && !photo.closest('[data-parallax]')) {
                    animate(photo, { scale: [1.35, 1] }, { duration: 1.5, ease: EASE, delay });
                }
            },
            { amount: 0.15 },
        );
    });
}

function revealOnScroll() {
    document.querySelectorAll('[data-reveal]').forEach((element) => {
        if (!isBelowFold(element)) {
            return;
        }

        element.style.opacity = '0';
        inView(
            element,
            () => {
                animate(element, { opacity: [0, 1], y: [40, 0] }, { duration: 0.9, ease: EASE });
            },
            { amount: 0.2 },
        );
    });

    document.querySelectorAll('[data-split-title]').forEach((title) => {
        if (!isBelowFold(title)) {
            showTitle(title);

            return;
        }

        letters(title).forEach((part) => (part.style.opacity = '0'));
        inView(title, () => showTitle(title), { amount: 0.4 });
    });
}

function moveWithScroll() {
    document.querySelectorAll('[data-parallax]').forEach((frame) => {
        const photo = frame.querySelector('img');

        if (photo) {
            scroll(animate(photo, { transform: ['scale(1.2) translateY(-7%)', 'scale(1.2) translateY(7%)'] }, { ease: 'linear' }), {
                target: frame,
                offset: ['start end', 'end start'],
            });
        }
    });

    document.querySelectorAll('[data-drift]').forEach((line, index) => {
        // Always from the right: from the left the first letters would be cut off.
        const distance = index % 2 ? 24 : 10;
        scroll(animate(line, { transform: [`translateX(${distance}vw)`, 'translateX(0vw)'] }, { ease: 'linear' }), {
            target: line,
            offset: ['start end', 'end 0.6'],
        });
    });

    // Story text lights up as it is read.
    document.querySelectorAll('[data-light]').forEach((line) => {
        scroll(animate(line, { opacity: [0.25, 1] }, { ease: 'linear' }), { target: line, offset: ['start 0.95', 'start 0.65'] });
    });
}

function tiltCards(root) {
    if (!matchMedia('(hover: hover) and (pointer: fine)').matches) {
        return;
    }

    const cards = root.matches?.('[data-tilt]') ? [root] : root.querySelectorAll('[data-tilt]');

    cards.forEach((card) => {
        const surface = card.querySelector('[data-tilt-surface]');

        card.addEventListener('pointermove', (event) => {
            const bounds = surface.getBoundingClientRect();
            const x = (event.clientX - bounds.left) / bounds.width - 0.5;
            const y = Math.min(1, (event.clientY - bounds.top) / bounds.height) - 0.5;
            animate(surface, { rotateX: y * -9, rotateY: x * 9 }, { type: 'spring', stiffness: 220, damping: 22 });
        });
        card.addEventListener('pointerleave', () => {
            animate(surface, { rotateX: 0, rotateY: 0 }, { type: 'spring', stiffness: 160, damping: 16 });
        });
    });
}

/** For cards added after the page loaded. */
export function animateCards(cards) {
    if (hasMotion()) {
        cards.forEach((card) => {
            unveilPhotos(card);
            tiltCards(card);
        });
    }
}

/** Where the browser supports it, the tapped photo grows into the product page. */
function carryPhotoToProduct() {
    document.addEventListener('click', (event) => {
        const photo = event.target.closest('[data-tilt]')?.querySelector('[data-tilt-surface]');

        if (photo && event.target.closest('a')) {
            document.querySelector('[data-main-photo]')?.style.setProperty('view-transition-name', 'none');
            photo.style.viewTransitionName = 'product-photo';
        }
    });
    addEventListener('pageshow', () => {
        document.querySelectorAll('[data-tilt-surface]').forEach((photo) => (photo.style.viewTransitionName = ''));
        document.querySelector('[data-main-photo]')?.style.removeProperty('view-transition-name');
    });
}

if (hasMotion()) {
    unveilPhotos(document);
    revealOnScroll();
    moveWithScroll();
    tiltCards(document);
    carryPhotoToProduct();
}

const section = document.querySelector('[data-scene]');

if (section) {
    const header = document.querySelector('header');
    const updateHeader = () => header.toggleAttribute('data-solid', section.getBoundingClientRect().bottom < 80);
    updateHeader();
    addEventListener('scroll', updateHeader, { passive: true });

    if (hasMotion()) {
        // Loaded only where it is used: Three.js is most of the site's JavaScript.
        import('./scene')
            .then(({ startScene }) => startScene(section))
            .catch(() => section.classList.add('is-static'))
            .finally(() => (window.sceneSettled = true));
    }
}
