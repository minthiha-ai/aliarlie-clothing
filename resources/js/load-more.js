import { animateCards } from './motion';

const nav = document.querySelector('[data-load-more]');

if (nav?.querySelector('[rel="next"]')) {
    const grid = document.querySelector('[data-cards]');
    const next = nav.querySelector('[rel="next"]');
    const problem = nav.querySelector('[data-load-problem]');
    const linkOf = (card) => card.querySelector('h3 a')?.href;
    let loadedPages = 0;
    let loading = null;

    const load = async () => {
        nav.dataset.loading = '';
        problem.hidden = true;

        try {
            const response = await fetch(next.href, { credentials: 'same-origin' });

            if (!response.ok) {
                throw new Error(`Page answered ${response.status}`);
            }

            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const more = page.querySelector('[data-load-more]');

            // A product added meanwhile shifts the pages, which would repeat a card.
            const known = new Set([...grid.children].map(linkOf));
            const cards = [...(page.querySelector('[data-cards]')?.children ?? [])].filter((card) => !known.has(linkOf(card)));
            grid.append(...cards);
            animateCards(cards);

            const { shown = nav.dataset.total, total } = more?.dataset ?? {};
            nav.querySelector('[data-shown-text]').textContent = shown;
            nav.querySelector('[data-shown-bar]').style.transform = `scaleX(${shown / (total ?? nav.dataset.total)})`;
            loadedPages++;

            const following = more?.querySelector('[rel="next"]');

            if (following) {
                next.href = following.href;
            } else {
                watcher.disconnect();
                next.remove();
                nav.dataset.done = '';
            }

            return true;
        } catch {
            // Stop loading by itself; the button lets people try again.
            watcher.disconnect();
            nav.dataset.failed = '';
            problem.hidden = false;

            return false;
        } finally {
            delete nav.dataset.loading;
        }
    };

    const loadOnce = () => (loading ??= load().finally(() => (loading = null)));

    const watcher = new IntersectionObserver(
        async ([entry]) => {
            if (entry.isIntersecting && (await loadOnce()) && next.isConnected) {
                // Observing again fires once more if the end is still in view.
                watcher.unobserve(nav);
                watcher.observe(nav);
            }
        },
        { rootMargin: '0px 0px 600px 0px' },
    );

    next.addEventListener('click', async (event) => {
        event.preventDefault();

        if ((await loadOnce()) && next.isConnected) {
            delete nav.dataset.failed;
            watcher.observe(nav);
        }
    });

    nav.dataset.auto = '';

    // Coming back from a product: load the same pages again, then return to the same place.
    addEventListener('pagehide', () => {
        history.replaceState({ ...history.state, loadedPages, scrollTop: scrollY }, '');
    });

    const before = history.state;

    if (before?.loadedPages) {
        for (let page = 0; page < before.loadedPages && next.isConnected; page++) {
            if (!(await loadOnce())) {
                break;
            }
        }

        scrollTo({ top: before.scrollTop, behavior: 'instant' });
    }

    if (next.isConnected && !('failed' in nav.dataset)) {
        watcher.observe(nav);
    }
}
