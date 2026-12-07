/**
 * FK Unsoed — Lightweight UI Transitions & Form Loading Feedback
 */
document.addEventListener('DOMContentLoaded', function () {
    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const mainEl = document.querySelector('.fku-page-main');

    // Reset state bila kembali lewat browser back/forward cache
    window.addEventListener('pageshow', function () {
        if (mainEl) {
            mainEl.classList.remove('is-leaving');
        }
        document.querySelectorAll('button[data-fku-submitting="1"]').forEach(btn => {
            btn.disabled = false;
            btn.classList.remove('is-loading');
            if (btn.dataset.fkuOriginalHtml) {
                btn.innerHTML = btn.dataset.fkuOriginalHtml;
            }
            delete btn.dataset.fkuSubmitting;
        });
    });

    // Transisi halus saat berpindah halaman internal
    if (mainEl && !prefersReducedMotion) {
        document.addEventListener('click', function (e) {
            const link = e.target.closest('a');
            if (!link) return;
            if (link.target === '_blank' || link.hasAttribute('download')) return;
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;

            const href = link.getAttribute('href');
            if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;
            if (link.origin !== window.location.origin) return;
            if (link.pathname === window.location.pathname && link.search === window.location.search) return;

            e.preventDefault();
            mainEl.classList.add('is-leaving');
            window.setTimeout(function () {
                window.location.href = link.href;
            }, 130);
        });
    }

    // Feedback loading pada tombol submit form (tanpa mengganggu download/print atau confirm cancel)
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (e.defaultPrevented || form.target === '_blank') return;
            const method = (form.getAttribute('method') || 'GET').toUpperCase();
            if (method === 'GET') return;

            const submitBtn = form.querySelector('button[type="submit"]:not([disabled]), button:not([type]):not([disabled])');
            if (!submitBtn || submitBtn.dataset.fkuSubmitting === '1') return;

            submitBtn.dataset.fkuSubmitting = '1';
            submitBtn.dataset.fkuOriginalHtml = submitBtn.innerHTML;
            submitBtn.classList.add('is-loading');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Memproses...';
        });
    });

    // Scroll-triggered reveal animations
    if (!prefersReducedMotion && 'IntersectionObserver' in window) {
        const revealTargets = document.querySelectorAll('.fku-card, .fku-card-botanical, .fku-band-botanical, .admin-card');
        if (revealTargets.length) {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.08, rootMargin: '0px 0px -24px 0px' });

            revealTargets.forEach((el, idx) => {
                const rect = el.getBoundingClientRect();
                if (rect.top > window.innerHeight * 0.92) {
                    el.classList.add('fku-reveal');
                    el.style.transitionDelay = `${Math.min((idx % 4) * 55, 165)}ms`;
                    observer.observe(el);
                }
            });
        }
    }
});
