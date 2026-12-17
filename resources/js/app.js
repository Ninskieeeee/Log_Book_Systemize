import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

import halfDay from './halfDay';
Alpine.data('halfDay', halfDay);
import calendarChange from "./calendar";
Alpine.data("calendarChange", calendarChange);
import passwordInput from "./passwordInput";
Alpine.data("passwordInput", passwordInput);
import monthCalendar from "./monthCalendar";
Alpine.data("monthCalendar", monthCalendar);

const applyLogbookTheme = (theme) => {
    const dark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.dataset.theme = dark ? 'dark' : 'light';
};

window.setLogbookTheme = (theme) => {
    Alpine.store('appearance').mode = theme;
    try { localStorage.setItem('logbook-theme', theme); } catch {}
    applyLogbookTheme(theme);
};

let initialMode = 'system';
try { initialMode = localStorage.getItem('logbook-theme') || 'system'; } catch {}
Alpine.store('appearance', { mode:initialMode });
applyLogbookTheme(initialMode);
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
    if (Alpine.store('appearance').mode === 'system') applyLogbookTheme('system');
});

Alpine.start();

const tabs = document.querySelector('.tabs');
if (tabs) {
    new ResizeObserver(([entry]) => {
        if (entry.contentRect.height) document.documentElement.style.setProperty('--tabs', entry.contentRect.height + 'px');
    }).observe(tabs);
}

document.querySelectorAll('.table-shell table').forEach(table => {
    const labels = Array.from(table.querySelectorAll('thead th'), th => th.textContent.trim());
    table.querySelectorAll('tbody td').forEach(td => td.dataset.label = labels[td.cellIndex]);
});

const saved = document.querySelector('[data-calendar-saved]');
if (saved) {
    try {
        saved.hidden = !sessionStorage.getItem('calendar-saved');
        sessionStorage.removeItem('calendar-saved');
    } catch {}
}

document.querySelectorAll('[data-toast]').forEach(toast => {
    setTimeout(() => toast.remove(), 4000);
});

document.addEventListener('submit', event => {
    if (event.defaultPrevented || event.target.closest('[data-export-dates]')) return;
    const button = event.submitter;
    if (button) setTimeout(() => {
        button.disabled = true;
        button.dataset.saving = '';
    }, 0);
});

document.addEventListener('click', event => {
    const link = event.target.closest('a[href]');
    if (!link || link.origin !== location.origin || link.target || link.download ||
        link.hash || event.ctrlKey || event.metaKey || event.defaultPrevented || !link.closest('nav,aside')) return;
    document.body.dataset.loading = '';
});
window.addEventListener('pageshow', () => {
    delete document.body.dataset.loading;
    document.querySelectorAll('[data-saving]').forEach(button => {
        button.disabled = false;
        delete button.dataset.saving;
    });
});
