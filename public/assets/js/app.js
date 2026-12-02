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

    const liveDay = document.querySelector('[data-live-day]');
    const liveDate = document.querySelector('[data-live-date]');
    const liveClock = document.querySelector('[data-live-clock]');
    if (liveDay && liveDate && liveClock) {
        const timeZone = 'Asia/Manila';
        const dayFormatter = new Intl.DateTimeFormat('en-US', { timeZone, weekday: 'long' });
        const dateFormatter = new Intl.DateTimeFormat('en-US', {
            timeZone, month: 'long', day: 'numeric', year: 'numeric',
        });
        const clockFormatter = new Intl.DateTimeFormat('en-US', {
            timeZone, hour: 'numeric', minute: '2-digit', hour12: true,
        });
        const updateClock = () => {
            const now = new Date();
            liveDay.textContent = dayFormatter.format(now).toUpperCase();
            liveDate.textContent = dateFormatter.format(now);
            liveClock.textContent = clockFormatter.format(now);
            liveClock.dateTime = now.toISOString();
        };

        updateClock();
        window.setInterval(updateClock, 1000);
    }

    document.querySelectorAll('.alert-dismissible').forEach((alert) => {
        let removalTimer;
        const finishDismissal = () => {
            window.clearTimeout(removalTimer);
            alert.removeEventListener('animationend', handleExitAnimation);
            alert.remove();
            bootstrap.Alert.getInstance(alert)?.dispose();
        };
        const handleExitAnimation = (event) => {
            if (event.target === alert && event.animationName === 'alert-slide-up') {
                finishDismissal();
            }
        };

        alert.addEventListener('close.bs.alert', (event) => {
            event.preventDefault();
            if (alert.classList.contains('alert-exiting')) return;
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                finishDismissal();
                return;
            }
            alert.addEventListener('animationend', handleExitAnimation);
            alert.classList.add('alert-exiting');
            removalTimer = window.setTimeout(finishDismissal, 400);
        });

        const dismiss = () => {
            if (alert.isConnected) {
                new bootstrap.Alert(alert).close();
            }
        };
        const dismissAfterVisible = () => window.setTimeout(dismiss, 4000);

        if (getComputedStyle(alert).animationName === 'alert-slide-down') {
            alert.addEventListener('animationend', (event) => {
                if (event.target === alert && event.animationName === 'alert-slide-down') {
                    dismissAfterVisible();
                }
            }, { once: true });
        } else {
            dismissAfterVisible();
        }
    });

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
