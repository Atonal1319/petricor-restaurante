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

for (const toggleButton of document.querySelectorAll('[data-toggle-password]')) {
    toggleButton.addEventListener('click', () => {
        const wrapper = toggleButton.closest('.password-field');
        const input = wrapper?.querySelector('input');
        if (!(input instanceof HTMLInputElement)) return;

        const reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        toggleButton.textContent = reveal ? 'Ocultar' : 'Mostrar';
        toggleButton.setAttribute('aria-pressed', String(reveal));
    });
}

const registerForm = document.querySelector('form[data-validate="register"]');
const passwordMeter = document.querySelector('[data-password-meter]');
const registerPassword = registerForm?.querySelector('input[name="password"]');

if (registerPassword instanceof HTMLInputElement && passwordMeter) {
    const updateMeter = () => {
        const length = registerPassword.value.length;
        const valid = length >= 12 && length <= 72;
        passwordMeter.textContent = `${length} / 12–72 caracteres${valid ? ' · longitud válida' : ''}`;
        passwordMeter.classList.toggle('is-valid', valid);
    };
    registerPassword.addEventListener('input', updateMeter);
    updateMeter();
}

function showFormFeedback(form, message) {
    const feedback = form.querySelector('[data-form-feedback]');
    if (!(feedback instanceof HTMLElement)) return;
    if (message === '') {
        feedback.textContent = '';
        feedback.hidden = true;
    } else {
        feedback.textContent = message;
        feedback.hidden = false;
    }
}

for (const form of document.querySelectorAll('form[data-validate]')) {
    form.addEventListener('submit', (event) => {
        const mode = form.getAttribute('data-validate');
        const emailInput = form.querySelector('input[name="email"]');
        const email = emailInput instanceof HTMLInputElement ? emailInput.value.trim() : '';
        const emailValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);

        if (mode === 'login') {
            const passwordInput = form.querySelector('input[name="password"]');
            const password = passwordInput instanceof HTMLInputElement ? passwordInput.value : '';
            if (!emailValid || password === '') {
                event.preventDefault();
                showFormFeedback(form, 'Ingresa un correo electrónico válido y tu contraseña.');
                return;
            }
        } else if (mode === 'register') {
            const nameInput = form.querySelector('input[name="nombre"]');
            const passwordInput = form.querySelector('input[name="password"]');
            const name = nameInput instanceof HTMLInputElement ? nameInput.value.trim() : '';
            const password = passwordInput instanceof HTMLInputElement ? passwordInput.value : '';
            if (name.length < 3 || !emailValid || password.length < 12 || password.length > 72) {
                event.preventDefault();
                showFormFeedback(form, 'Revisa tu nombre (mínimo 3 caracteres), correo válido y contraseña (12 a 72 caracteres).');
                return;
            }
        } else if (mode === 'reservation') {
            const nameInput = form.querySelector('input[name="nombre"]');
            const phoneInput = form.querySelector('input[name="telefono"]');
            const dateInput = form.querySelector('input[name="fecha"]');
            const timeInput = form.querySelector('input[name="hora"]');
            const name = nameInput instanceof HTMLInputElement ? nameInput.value.trim() : '';
            const phone = phoneInput instanceof HTMLInputElement ? phoneInput.value.trim() : '';
            const dateVal = dateInput instanceof HTMLInputElement ? dateInput.value : '';
            const timeVal = timeInput instanceof HTMLInputElement ? timeInput.value : '';
            const chosen = dateVal && timeVal ? new Date(`${dateVal}T${timeVal}`) : null;

            if (name.length < 3 || !emailValid || phone === '' || !chosen || Number.isNaN(chosen.getTime()) || chosen <= new Date()) {
                event.preventDefault();
                showFormFeedback(form, 'Completa tus datos de contacto e indica una fecha y hora futuras.');
                return;
            }
        }

        showFormFeedback(form, '');
    });
}

for (const orderForm of document.querySelectorAll('form.quick-order')) {
    orderForm.addEventListener('submit', (event) => {
        const qtyInput = orderForm.querySelector('input[type="number"]');
        if (!(qtyInput instanceof HTMLInputElement)) return;
        const qty = Number(qtyInput.value);
        if (!Number.isInteger(qty) || qty < 1 || qty > 20) {
            event.preventDefault();
            qtyInput.setCustomValidity('Selecciona una cantidad entera entre 1 y 20.');
            qtyInput.reportValidity();
        } else {
            qtyInput.setCustomValidity('');
        }
    });
}
