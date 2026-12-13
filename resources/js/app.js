/**
 * Interaksi dasar: menu mobile, tampil/sembunyi kata sandi,
 * tutup notifikasi, animasi muncul saat scroll, dan status loading form.
 */

function initToggles() {
    document.querySelectorAll('[data-toggle-target]').forEach((button) => {
        button.addEventListener('click', () => {
            const target = document.querySelector(button.dataset.toggleTarget);

            if (!target) {
                return;
            }

            const hidden = target.classList.toggle('hidden');
            button.setAttribute('aria-expanded', String(!hidden));
        });
    });
}

function initPasswordToggle() {
    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.togglePassword);

            if (!input) {
                return;
            }

            const show = input.type === 'password';

            input.type = show ? 'text' : 'password';
            button.textContent = show ? 'Sembunyi' : 'Lihat';
            button.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    });
}

function initDismiss() {
    document.querySelectorAll('[data-dismiss]').forEach((button) => {
        button.addEventListener('click', () => {
            const alert = button.closest('.alert');

            if (alert) {
                alert.remove();
            }
        });
    });
}

function initReveal() {
    const items = document.querySelectorAll('.reveal');

    if (items.length === 0) {
        return;
    }

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (reduceMotion || !('IntersectionObserver' in window)) {
        items.forEach((item) => item.classList.add('is-visible'));

        return;
    }

    const observer = new IntersectionObserver(
        (entries, obs) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    obs.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.12 },
    );

    items.forEach((item) => observer.observe(item));
}

function resetLoadingForms() {
    document.querySelectorAll('form[data-loading] [type="submit"]').forEach((button) => {
        if (button.dataset.originalText) {
            button.textContent = button.dataset.originalText;
            delete button.dataset.originalText;
        }

        button.disabled = false;
    });
}

function initLoadingForms() {
    document.querySelectorAll('form[data-loading]').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[type="submit"]');

            if (!button || button.disabled) {
                return;
            }

            button.dataset.originalText = button.textContent;
            button.textContent = button.dataset.loadingText || 'Memproses...';

            // Ditunda agar pengiriman form tidak ikut terhenti.
            setTimeout(() => {
                button.disabled = true;
            }, 0);
        });
    });

    // Tombol kembali pada peramban memulihkan halaman dari cache.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            resetLoadingForms();
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initToggles();
    initPasswordToggle();
    initDismiss();
    initReveal();
    initLoadingForms();
});
