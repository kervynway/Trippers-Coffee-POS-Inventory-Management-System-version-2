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

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = document.getElementById(button.dataset.passwordToggle);
        if (!input) {
            return;
        }

        button.addEventListener('click', () => {
            const visible = input.type === 'text';
            input.type = visible ? 'password' : 'text';
            button.classList.toggle('is-visible', !visible);
            button.setAttribute('aria-pressed', String(!visible));
            button.setAttribute('aria-label', visible ? 'Show password' : 'Hide password');
        });
    });

    const root = document.documentElement;
    const themeKey = 'trippers-theme';

    const syncThemeButtons = (theme) => {
        const isDark = theme === 'dark';
        document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
            button.setAttribute('aria-pressed', String(isDark));
            button.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
            button.setAttribute('title', isDark ? 'Switch to light mode' : 'Switch to dark mode');
        });
    };

    const applyTheme = (theme) => {
        root.dataset.theme = theme;
        root.dataset.bsTheme = theme;
        syncThemeButtons(theme);
    };

    const currentTheme = () => (root.dataset.theme === 'dark' ? 'dark' : 'light');

    applyTheme(currentTheme());

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const next = currentTheme() === 'dark' ? 'light' : 'dark';
            try {
                localStorage.setItem(themeKey, next);
            } catch (error) {}
            applyTheme(next);
        });
    });
});
