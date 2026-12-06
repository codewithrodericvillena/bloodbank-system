

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// Any submit button with data-confirm="message" asks first; Cancel stops the form.
document.addEventListener('submit', (event) => {
    const message = event.submitter?.dataset.confirm;

    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

// Charts are only downloaded on pages that have a <canvas data-chart>.
if (document.querySelector('canvas[data-chart]')) {
    import('./charts');
}

// A button with data-print opens the browser's print dialog (used by the donation certificate).
document.addEventListener('click', (event) => {
    if (event.target.closest('[data-print]')) {
        window.print();
    }
});
