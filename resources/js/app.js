// Mobile menu toggle.
const menuButton = document.querySelector('[data-menu-toggle]');
const menuPanel = document.querySelector('[data-menu-panel]');

if (menuButton && menuPanel) {
    const setOpen = (open) => {
        menuButton.setAttribute('aria-expanded', String(open));
        menuPanel.hidden = !open;
    };

    menuButton.addEventListener('click', () => {
        setOpen(menuButton.getAttribute('aria-expanded') !== 'true');
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menuButton.getAttribute('aria-expanded') === 'true') {
            setOpen(false);
            menuButton.focus();
        }
    });
}

// Hide the sticky mobile CTA while a form (data-hide-mobile-cta) is on screen.
const cta = document.querySelector('[data-mobile-cta]');
const targets = document.querySelectorAll('[data-hide-mobile-cta]');

if (cta && targets.length && 'IntersectionObserver' in window) {
    const visible = new Set();
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                visible.add(entry.target);
            } else {
                visible.delete(entry.target);
            }
        });
        cta.hidden = visible.size > 0;
    });
    targets.forEach((el) => observer.observe(el));
}

// Desktop dropdown (header "Solutions" group).
document.querySelectorAll('[data-dropdown]').forEach((root) => {
    const toggle = root.querySelector('[data-dropdown-toggle]');
    const panel = root.querySelector('[data-dropdown-panel]');
    if (!toggle || !panel) {
        return;
    }

    const isOpen = () => toggle.getAttribute('aria-expanded') === 'true';
    const setOpen = (open) => {
        toggle.setAttribute('aria-expanded', String(open));
        panel.hidden = !open;
    };

    toggle.addEventListener('click', () => setOpen(!isOpen()));

    root.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen()) {
            setOpen(false);
            toggle.focus();
        }
    });

    root.addEventListener('focusout', (event) => {
        if (isOpen() && event.relatedTarget && !root.contains(event.relatedTarget)) {
            setOpen(false);
        }
    });

    document.addEventListener('click', (event) => {
        if (isOpen() && !root.contains(event.target)) {
            setOpen(false);
        }
    });
});

// Mobile accordion sections.
document.querySelectorAll('[data-accordion-toggle]').forEach((button) => {
    const panel = document.getElementById(button.getAttribute('aria-controls'));
    const icon = button.querySelector('[data-accordion-icon]');
    if (!panel) {
        return;
    }
    button.addEventListener('click', () => {
        const open = button.getAttribute('aria-expanded') !== 'true';
        button.setAttribute('aria-expanded', String(open));
        panel.hidden = !open;
        icon?.classList.toggle('rotate-180', open);
    });
});

import './catalog';
import './lead-form';
