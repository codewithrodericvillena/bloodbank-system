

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
