import './bootstrap';

// Mobile navigation toggle.
document.addEventListener('DOMContentLoaded', () => {
    // Sticky header gains a soft shadow once the page scrolls.
    const header = document.querySelector('[data-site-header]');
    if (header) {
        const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }
    const toggle = document.querySelector('[data-nav-toggle]');
    const nav = document.querySelector('[data-mobile-nav]');
    if (toggle && nav) {
        toggle.addEventListener('click', () => {
            const hidden = nav.classList.toggle('hidden');
            toggle.setAttribute('aria-expanded', String(!hidden));
        });
    }

    // Calendar free day -> fill the booking form date.
    document.querySelectorAll('[data-book-date]').forEach((link) => {
        link.addEventListener('click', () => {
            const dateInput = document.querySelector('#booking-form input[name="date"]');
            if (dateInput) {
                dateInput.value = link.getAttribute('data-book-date');
                dateInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    });

    // Delete / destructive confirmations.
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    // Image preview before upload.
    document.querySelectorAll('input[type="file"][data-preview-for]').forEach((input) => {
        input.addEventListener('change', () => {
            const key = input.dataset.previewFor;
            const img = document.querySelector(`[data-preview-img="${key}"]`);
            const empty = document.querySelector(`[data-preview-empty="${key}"]`);
            const file = input.files && input.files[0];
            if (!file || !img) return;
            const reader = new FileReader();
            reader.onload = (event) => {
                img.src = event.target.result;
                img.classList.remove('hidden');
                if (empty) empty.classList.add('hidden');
            };
            reader.readAsDataURL(file);
        });
    });

    // Scroll reveal (staggered, respects prefers-reduced-motion via CSS).
    const revealEls = document.querySelectorAll('[data-reveal]');
    if (revealEls.length > 0) {
        document.documentElement.classList.add('reveal-ready');
        if (!('IntersectionObserver' in window)) {
            revealEls.forEach((el) => el.classList.add('is-visible'));
        } else {
            const io = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        const el = entry.target;
                        const delay = Number(el.dataset.revealDelay || 0);
                        if (delay > 0) {
                            el.style.transitionDelay = `${delay}ms`;
                            // Clear after the reveal so hover transitions
                            // on the same element stay snappy.
                            el.addEventListener('transitionend', () => {
                                el.style.transitionDelay = '';
                            }, { once: true });
                        }
                        el.classList.add('is-visible');
                        io.unobserve(el);
                    }
                });
            }, { threshold: 0.1 });
            revealEls.forEach((el) => io.observe(el));
        }
    }
});
