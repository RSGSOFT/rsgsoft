// Catalog: filter sheet, card image fallback, category rail position. Vanilla, progressive:
// without this file the filter panel is visible and every link and the GET form still work.

// Filter sheet (below 1000px): the same form node moves into a native <dialog>.
const sheet = document.querySelector('[data-filter-sheet]');
const form = document.getElementById('filter-form');
const panel = document.getElementById('filters');

if (sheet && form && panel && typeof sheet.showModal === 'function') {
    const body = sheet.querySelector('[data-sheet-body]');
    const openers = document.querySelectorAll('[data-filter-open]');
    const wide = window.matchMedia('(min-width: 1000px)');

    const openSheet = () => {
        body.appendChild(form);
        sheet.showModal();
        sheet.querySelector('[data-sheet-close]')?.focus();
        openers.forEach((opener) => opener.setAttribute('aria-expanded', 'true'));
    };

    openers.forEach((opener) => {
        opener.setAttribute('aria-haspopup', 'dialog');
        opener.setAttribute('aria-expanded', 'false');
        opener.addEventListener('click', (event) => {
            event.preventDefault();
            openSheet();
        });
    });

    sheet.querySelectorAll('[data-sheet-close]').forEach((button) => {
        button.addEventListener('click', () => sheet.close());
    });

    // Tap on the backdrop: the dialog itself is the target, its content fills the box.
    sheet.addEventListener('click', (event) => {
        if (event.target === sheet) {
            sheet.close();
        }
    });

    // Fires for Escape, the close button, the backdrop and the Android back gesture.
    // Closing without applying discards changes: reset() restores the server-rendered ticks.
    sheet.addEventListener('close', () => {
        form.reset();
        panel.appendChild(form);
        openers.forEach((opener) => opener.setAttribute('aria-expanded', 'false'));
    });

    wide.addEventListener('change', () => {
        if (wide.matches && sheet.open) {
            sheet.close();
        }
    });
}

// A card image that fails to load shows the same fallback as a card without an image.
const markFailed = (img) => img.closest('.card-stage, .gallery-stage')?.setAttribute('data-failed', '');

document.addEventListener(
    'error',
    (event) => {
        if (event.target instanceof HTMLImageElement && event.target.matches('.card-stage > img, .gallery-stage > img')) {
            markFailed(event.target);
        }
        // A vendor logo that fails to load disappears; the name next to it remains.
        if (event.target instanceof HTMLImageElement && event.target.matches('[data-logo-img]')) {
            event.target.hidden = true;
        }
    },
    true,
);

document.querySelectorAll('.card-stage > img, .gallery-stage > img').forEach((img) => {
    if (img.complete && img.naturalWidth === 0) {
        markFailed(img);
    }
});

document.querySelectorAll('[data-logo-img]').forEach((img) => {
    if (img.complete && img.naturalWidth === 0) {
        img.hidden = true;
    }
});

// Keep the current category chip in view when the rail scrolls sideways.
document.querySelectorAll('[data-rail]').forEach((rail) => {
    const current = rail.querySelector('[aria-current="page"]');
    if (current && rail.scrollWidth > rail.clientWidth) {
        rail.scrollLeft = current.offsetLeft - (rail.clientWidth - current.offsetWidth) / 2;
    }
});

// Product gallery: a thumb swaps the main image, the main image opens a native <dialog> lightbox.
// Without this file every thumb and the main image are plain links to the full image.
document.querySelectorAll('[data-gallery]').forEach((root) => {
    const main = root.querySelector('[data-gallery-main]');
    const mainImg = main?.querySelector('img');
    const thumbs = [...root.querySelectorAll('[data-gallery-thumb]')];
    const box = root.querySelector('[data-lightbox]');

    if (!main || !mainImg) {
        return;
    }

    const read = (el) => ({
        full: el.getAttribute('href'),
        src: el.dataset.src,
        srcset: el.dataset.srcset,
        alt: el.dataset.alt,
    });
    const items = thumbs.length ? thumbs.map(read) : [read(main)];
    let current = 0;

    const select = (index) => {
        current = index;
        const item = items[index];
        main.setAttribute('href', item.full);
        main.removeAttribute('data-failed');
        mainImg.src = item.src;
        if (item.srcset) {
            mainImg.srcset = item.srcset;
        } else {
            mainImg.removeAttribute('srcset');
        }
        mainImg.alt = item.alt;
        thumbs.forEach((thumb, i) => {
            if (i === index) {
                thumb.setAttribute('aria-current', 'true');
            } else {
                thumb.removeAttribute('aria-current');
            }
        });
    };

    thumbs.forEach((thumb, index) => {
        thumb.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) {
                return;
            }
            event.preventDefault();
            select(index);
        });
    });

    if (!box || typeof box.showModal !== 'function') {
        return;
    }

    const boxImg = box.querySelector('[data-lightbox-img]');
    boxImg?.addEventListener('error', () => box.close());
    const count = box.querySelector('[data-lightbox-count]');

    const show = (index) => {
        const total = items.length;
        const next = (index + total) % total;
        select(next);
        boxImg.src = items[next].full;
        boxImg.alt = items[next].alt;
        if (count && total > 1) {
            count.textContent = `${next + 1} / ${total}`;
        }
    };

    main.addEventListener('click', (event) => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) {
            return;
        }
        event.preventDefault();
        show(current);
        box.showModal();
        box.querySelector('[data-lightbox-close]')?.focus();
    });

    box.querySelector('[data-lightbox-close]')?.addEventListener('click', () => box.close());
    box.querySelector('[data-lightbox-prev]')?.addEventListener('click', () => show(current - 1));
    box.querySelector('[data-lightbox-next]')?.addEventListener('click', () => show(current + 1));

    // Tap on the backdrop: the dialog itself is the target.
    box.addEventListener('click', (event) => {
        if (event.target === box) {
            box.close();
        }
    });

    box.addEventListener('keydown', (event) => {
        if (items.length < 2) {
            return;
        }
        if (event.key === 'ArrowLeft') {
            show(current - 1);
        } else if (event.key === 'ArrowRight') {
            show(current + 1);
        }
    });

    // Swipe on touch screens.
    let startX = null;
    box.addEventListener('touchstart', (event) => {
        startX = event.touches[0].clientX;
    }, { passive: true });
    box.addEventListener('touchend', (event) => {
        if (startX === null || items.length < 2) {
            return;
        }
        const delta = event.changedTouches[0].clientX - startX;
        startX = null;
        if (Math.abs(delta) > 50) {
            show(delta < 0 ? current + 1 : current - 1);
        }
    });

    // Escape, the close button and the backdrop all end here; focus goes back to the image that opened it.
    box.addEventListener('close', () => {
        boxImg.removeAttribute('src');
        main.focus();
    });
});

// Compare list: card toggle, tray, product-page link and compare page. The list lives in localStorage as
// [{slug, name}], at most 3. Every read is validated and the DOM is built with textContent, so a corrupted or
// hand-edited value can neither throw nor inject. Without this file the toggle and tray are hidden by CSS.
const KEY = 'rsg.compare.v1';
const MAX = 3;
const SLUG = /^[a-z0-9]+(?:-[a-z0-9]+)*$/;
const root = document.documentElement;
let memory = [];

const clean = (raw) => {
    let data;
    try {
        data = JSON.parse(raw);
    } catch {
        return [];
    }
    const list = [];
    (Array.isArray(data) ? data : []).forEach((item) => {
        if (item && typeof item.slug === 'string' && typeof item.name === 'string' && item.slug.length < 256
            && SLUG.test(item.slug) && !list.some((known) => known.slug === item.slug)) {
            list.push({ slug: item.slug, name: item.name.slice(0, 200) });
        }
    });
    return list.slice(0, MAX);
};

// Blocked storage: the in-memory copy keeps the page working until it is reloaded.
const read = () => {
    try {
        const raw = localStorage.getItem(KEY);
        memory = raw === null ? [] : clean(raw);
    } catch {
        /* keep memory */
    }
    return memory;
};

const write = (list) => {
    memory = list;
    try {
        localStorage.setItem(KEY, JSON.stringify(list));
    } catch {
        /* keep memory */
    }
};

const href = (base, list) => base + (list.length ? `?p=${list.map((item) => item.slug).join(',')}` : '');
const toggles = document.querySelectorAll('[data-compare-toggle]');
const tray = document.querySelector('[data-compare-tray]');
const link = document.querySelector('[data-compare-link]');
const statuses = document.querySelectorAll('[data-compare-status]');
const base = tray?.dataset.url ?? link?.getAttribute('href');
const hush = () => statuses.forEach((el) => {
    el.textContent = '';
});

const render = () => {
    const list = read();
    if (list.length < MAX) {
        hush();
    }
    toggles.forEach((box) => {
        const on = list.some((item) => item.slug === box.dataset.slug);
        box.checked = on;
        box.closest('.product-card')?.toggleAttribute('data-in-compare', on);
    });
    if (link) {
        link.hidden = !list.length;
        link.textContent = link.dataset.text.replace(':count', () => list.length);
        link.href = href(base, list);
    }
    if (!tray) {
        return;
    }
    tray.hidden = !list.length;
    root.classList.toggle('has-tray', list.length > 0);
    root.classList.toggle('tray-phone', list.length > 0 && !tray.hasAttribute('data-md-only'));
    tray.querySelector('[data-compare-count]').textContent = `${list.length} / ${MAX}`;
    const hint = tray.querySelector('[data-compare-hint]');
    hint.textContent = list.length === 1 ? hint.dataset.text : '';
    tray.querySelector('[data-compare-go]').href = href(base, list);
    const template = tray.querySelector('template');
    tray.querySelector('[data-compare-items]').replaceChildren(...list.map((item) => {
        const li = template.content.firstElementChild.cloneNode(true);
        li.querySelector('span').textContent = item.name;
        const button = li.querySelector('button');
        button.dataset.slug = item.slug;
        button.setAttribute('aria-label', tray.dataset.remove.replace(':name', () => item.name));
        return li;
    }));
};

let timer;
const say = () => {
    statuses.forEach((el) => {
        el.textContent = el.dataset.message;
    });
    clearTimeout(timer);
    timer = setTimeout(hush, 6000);
};

document.addEventListener('change', (event) => {
    const box = event.target;
    if (!(box instanceof HTMLInputElement) || !box.matches('[data-compare-toggle]')) {
        return;
    }
    const list = read();
    const slug = box.dataset.slug;
    if (!box.checked) {
        write(list.filter((item) => item.slug !== slug));
    } else if (!list.some((item) => item.slug === slug)) {
        if (list.length >= MAX) {
            box.checked = false;
            say();
            return;
        }
        write([...list, { slug, name: box.dataset.name }]);
    }
    render();
});

// Tray "Clear" and item ×, and on the compare page the column × and "Clear" links: update the store, then the link is followed.
document.addEventListener('click', (event) => {
    const el = event.target instanceof Element
        ? event.target.closest('[data-compare-clear], [data-compare-remove], [data-compare-items] button')
        : null;
    if (el) {
        write(el.hasAttribute('data-compare-clear') ? [] : read().filter((item) => item.slug !== el.dataset.slug));
        render();
        // The last column's × lands on the empty state even when the store still holds a product not shown here.
        if (el.matches('a[data-compare-remove]') && !el.search) {
            el.search = 'p=';
        }
    }
});

window.addEventListener('storage', (event) => {
    if (event.key === KEY || event.key === null) {
        render();
    }
});
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        render();
    }
});
render();

// Compare page: dropped slugs leave the store; a bare URL with stored items goes to ?p=… (a shared ?p= link never
// overwrites the store). A URL that has p, even when every slug was dropped, never redirects, so there is no loop.
const comparePage = document.querySelector('[data-compare-page]');
if (comparePage) {
    const gone = (document.querySelector('[data-compare-missing]')?.dataset.compareMissing ?? '').split(',');
    let list = read();
    if (list.some((item) => gone.includes(item.slug))) {
        list = list.filter((item) => !gone.includes(item.slug));
        write(list);
    }
    if (list.length && !new URLSearchParams(location.search).has('p')) {
        location.replace(href(comparePage.dataset.url, list));
    }
}
