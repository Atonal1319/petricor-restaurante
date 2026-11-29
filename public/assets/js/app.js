'use strict';

const menuToggle = document.querySelector('.menu-toggle');
const navLinks = document.querySelector('#nav-links');
const siteHeader = document.querySelector('.site-header');

function setNavigationOpen(open, returnFocus = false) {
    if (!menuToggle || !navLinks) return;

    menuToggle.setAttribute('aria-expanded', String(open));
    menuToggle.setAttribute('aria-label', open ? 'Cerrar navegación' : 'Abrir navegación');
    navLinks.classList.toggle('open', open);
    document.body.classList.toggle('menu-open', open);

    if (open) {
        requestAnimationFrame(() => navLinks.querySelector('a, button')?.focus());
    } else if (returnFocus) {
        menuToggle.focus();
    }
}

menuToggle?.addEventListener('click', () => {
    setNavigationOpen(menuToggle.getAttribute('aria-expanded') !== 'true');
});

navLinks?.addEventListener('click', (event) => {
    if (event.target === navLinks) {
        setNavigationOpen(false, true);
    } else if (event.target instanceof Element && event.target.closest('a')) {
        setNavigationOpen(false);
    }
});

if (siteHeader) {
    let headerFramePending = false;
    const updateHeader = () => {
        if (headerFramePending) return;
        headerFramePending = true;
        requestAnimationFrame(() => {
            siteHeader.classList.toggle('is-scrolled', window.scrollY > 24);
            headerFramePending = false;
        });
    };

    window.addEventListener('scroll', updateHeader, { passive: true });
    updateHeader();
}

document.addEventListener('keydown', (event) => {
    if (!navLinks?.classList.contains('open')) return;

    if (event.key === 'Escape') {
        setNavigationOpen(false, true);
        return;
    }

    if (event.key === 'Tab') {
        const focusable = [...navLinks.querySelectorAll('a[href], button:not([disabled]), input:not([disabled])')]
            .filter((element) => element.getClientRects().length > 0);
        const first = focusable[0];
        const last = focusable[focusable.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last?.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first?.focus();
        }
    }
});

const menuSearch = document.querySelector('#menu-search');
const menuCards = [...document.querySelectorAll('[data-menu-item]')];
const menuSections = [...document.querySelectorAll('[data-menu-section]')];
const menuFilters = [...document.querySelectorAll('[data-menu-filter]')];
const menuResults = document.querySelector('#menu-results');
const menuEmpty = document.querySelector('#menu-empty');
let activeCategory = 'all';

function normalizeText(value) {
    return value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es');
}

function filterMenu() {
    if (menuCards.length === 0) return;

    const query = normalizeText(menuSearch instanceof HTMLInputElement ? menuSearch.value.trim() : '');
    let visibleCount = 0;
    const visibleCategories = new Set();

    for (const card of menuCards) {
        const categoryMatches = activeCategory === 'all' || card.dataset.category === activeCategory;
        const textMatches = normalizeText(card.dataset.search ?? '').includes(query);
        const visible = categoryMatches && textMatches;
        card.hidden = !visible;
        if (visible) {
            visibleCount += 1;
            visibleCategories.add(card.dataset.category);
        }
    }

    for (const section of menuSections) {
        section.hidden = !visibleCategories.has(section.dataset.category);
    }

    if (menuResults) {
        const resultLabel = visibleCount === 1 ? 'platillo encontrado' : 'platillos encontrados';
        menuResults.textContent = activeCategory === 'all' && query === ''
            ? `${visibleCount} ${visibleCount === 1 ? 'platillo disponible' : 'platillos disponibles'}`
            : `${visibleCount} ${resultLabel}`;
    }
    if (menuEmpty instanceof HTMLElement) {
        menuEmpty.hidden = visibleCount > 0;
    }
}

for (const filter of menuFilters) {
    filter.addEventListener('click', () => {
        activeCategory = filter.dataset.menuFilter ?? 'all';
        for (const button of menuFilters) {
            const active = button === filter;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', String(active));
        }
        filterMenu();
    });
}

menuSearch?.addEventListener('input', filterMenu);
