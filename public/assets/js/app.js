/* Small shared utilities for forms, confirmations, and printing. */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-confirm]').forEach((element) => {
        element.addEventListener('submit', (event) => {
            if (!window.confirm(element.dataset.confirm || 'Are you sure?')) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('[data-print]').forEach((button) => {
        button.addEventListener('click', () => window.print());
    });

    setTimeout(() => {
        document.querySelectorAll('.alert-dismissible').forEach((alert) => {
            const close = new bootstrap.Alert(alert);
            close.close();
        });
    }, 6000);
});
