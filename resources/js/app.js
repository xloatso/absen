import './bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    // Mobile navbar drawer toggle
    const menuToggle = document.querySelector('[data-mobile-menu-toggle]');
    const mobileMenu = document.querySelector('[data-mobile-menu]');
    if (menuToggle && mobileMenu) {
        menuToggle.addEventListener('click', () => {
            const isHidden = mobileMenu.classList.toggle('hidden');
            menuToggle.setAttribute('aria-expanded', String(!isHidden));
        });
    }

    // Dismissible flash alerts
    document.querySelectorAll('[data-dismiss-alert]').forEach((btn) => {
        btn.addEventListener('click', () => {
            btn.closest('[data-alert]')?.remove();
        });
    });

    // Live server-seeded WIB clock
    document.querySelectorAll('[data-wib-clock]').forEach((el) => {
        const initialIso = el.getAttribute('data-server-time');
        if (!initialIso) return;
        let currentMs = Date.parse(initialIso);
        if (Number.isNaN(currentMs)) return;

        const pad = (n) => String(n).padStart(2, '0');
        const render = () => {
            const d = new Date(currentMs + 7 * 60 * 60 * 1000);
            const hh = pad(d.getUTCHours());
            const mm = pad(d.getUTCMinutes());
            const ss = pad(d.getUTCSeconds());
            el.textContent = `${hh}:${mm}:${ss} WIB`;
        };

        render();
        setInterval(() => {
            currentMs += 1000;
            render();
        }, 1000);
    });

    // Countdown to 00:00 WIB
    document.querySelectorAll('[data-wib-countdown]').forEach((el) => {
        const initialIso = el.getAttribute('data-server-time');
        if (!initialIso) return;
        let currentMs = Date.parse(initialIso);
        if (Number.isNaN(currentMs)) return;

        const pad = (n) => String(n).padStart(2, '0');
        const render = () => {
            const wibNow = new Date(currentMs + 7 * 60 * 60 * 1000);
            const secsUsed =
                wibNow.getUTCHours() * 3600 +
                wibNow.getUTCMinutes() * 60 +
                wibNow.getUTCSeconds();
            const remaining = Math.max(0, 86400 - secsUsed);
            const h = Math.floor(remaining / 3600);
            const m = Math.floor((remaining % 3600) / 60);
            const s = remaining % 60;
            el.textContent = `${pad(h)} jam ${pad(m)} mnt ${pad(s)} dtk`;
        };

        render();
        setInterval(() => {
            currentMs += 1000;
            render();
        }, 1000);
    });

    // Password visibility toggles
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-toggle-password');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', String(show));
            const showLabel = btn.querySelector('[data-eye-show]');
            const hideLabel = btn.querySelector('[data-eye-hide]');
            if (showLabel && hideLabel) {
                showLabel.classList.toggle('hidden', show);
                hideLabel.classList.toggle('hidden', !show);
            }
        });
    });
});
