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
    const navBackdrop = document.querySelector('[data-mobile-nav-backdrop]');
    if (toggle && nav) {
        let navOpen = false;
        const setMobileNav = (open, { focusToggle = false } = {}) => {
            navOpen = open;
            nav.classList.toggle('is-open', open);
            nav.setAttribute('aria-hidden', String(!open));
            if (open) nav.removeAttribute('inert');
            else nav.setAttribute('inert', '');
            toggle.setAttribute('aria-expanded', String(open));
            toggle.setAttribute('aria-label', open ? 'মেনু বন্ধ করুন' : 'মেনু খুলুন');
            document.body.style.overflow = open ? 'hidden' : '';
            if (navBackdrop) {
                if (open) {
                    navBackdrop.hidden = false;
                    requestAnimationFrame(() => navBackdrop.classList.add('is-open'));
                } else {
                    navBackdrop.classList.remove('is-open');
                    window.setTimeout(() => {
                        if (!navOpen) navBackdrop.hidden = true;
                    }, 220);
                }
            }
            if (focusToggle) toggle.focus();
        };
        nav.setAttribute('inert', '');
        toggle.addEventListener('click', () => setMobileNav(!navOpen));
        navBackdrop?.addEventListener('click', () => setMobileNav(false));
        nav.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => setMobileNav(false));
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && navOpen) {
                setMobileNav(false, { focusToggle: true });
            }
        });
        window.addEventListener('resize', () => {
            if (navOpen && window.innerWidth >= 1024) setMobileNav(false);
        }, { passive: true });
    }

    // Speaker directory: subject options follow the selected
    // category in the restored top filter form. Without JS the
    // server still renders the right options after submitting.
    const directoryForm = document.querySelector('[data-directory-form]');
    if (directoryForm) {
        const categorySelect = directoryForm.querySelector('[data-directory-category]');
        const topicSelect = directoryForm.querySelector('[data-directory-topic]');

        if (categorySelect && topicSelect) {
            let topicGroups = {};
            try {
                topicGroups = JSON.parse(topicSelect.dataset.topicGroups || '{}');
            } catch {
                topicGroups = {};
            }

            categorySelect.addEventListener('change', () => {
                const topics = topicGroups[categorySelect.value] || topicGroups.islamic || {};
                const selected = topicSelect.value;

                topicSelect.replaceChildren(new Option('সব বিষয়', ''));
                Object.entries(topics).forEach(([value, label]) => {
                    topicSelect.append(new Option(label, value));
                });
                topicSelect.value = Object.hasOwn(topics, selected) ? selected : '';
            });
        }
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

    // Verified-badge explanation popover. One shared instance in the
    // layout, opened by the info button beside any verified badge.
    // Closes on backdrop click, close button or Escape; focus moves
    // into the dialog on open and returns to the button on close.
    const verifiedPopover = document.getElementById('verified-info-popover');
    if (verifiedPopover) {
        let verifiedTrigger = null;

        const openVerifiedInfo = (trigger) => {
            verifiedTrigger = trigger;
            verifiedPopover.hidden = false;
            document.body.style.overflow = 'hidden';
            requestAnimationFrame(() => {
                verifiedPopover.classList.add('is-open');
                verifiedPopover.querySelector('.verified-popover-close')?.focus();
            });
        };

        const closeVerifiedInfo = () => {
            if (verifiedPopover.hidden) return;
            verifiedPopover.classList.remove('is-open');
            document.body.style.overflow = '';
            window.setTimeout(() => {
                verifiedPopover.hidden = true;
            }, 200);
            verifiedTrigger?.focus();
            verifiedTrigger = null;
        };

        document.addEventListener('click', (event) => {
            const trigger = event.target.closest('[data-verified-info]');
            if (trigger) {
                event.preventDefault();
                openVerifiedInfo(trigger);
                return;
            }
            if (event.target.closest('[data-verified-close]')) {
                closeVerifiedInfo();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeVerifiedInfo();
            }
        });
    }

    // Authenticated dashboard shell: mobile drawer, desktop
    // collapse, account dropdown and section-anchor active state.
    const dashboardShell = document.querySelector('[data-dashboard-shell]');
    if (dashboardShell) {
        const openButton = dashboardShell.querySelector('[data-dashboard-open]');
        const closeButton = dashboardShell.querySelector('[data-dashboard-close]');
        const overlay = dashboardShell.querySelector('[data-dashboard-overlay]');
        const collapseButton = dashboardShell.querySelector('[data-dashboard-collapse]');

        const setNavOpen = (open) => {
            dashboardShell.classList.toggle('is-nav-open', open);
            openButton?.setAttribute('aria-expanded', String(open));
            document.body.style.overflow = open && window.innerWidth < 1024 ? 'hidden' : '';
            if (open && window.innerWidth < 1024) {
                closeButton?.focus();
            }
        };

        openButton?.addEventListener('click', () => setNavOpen(true));
        closeButton?.addEventListener('click', () => {
            setNavOpen(false);
            openButton?.focus();
        });
        overlay?.addEventListener('click', () => setNavOpen(false));
        dashboardShell.querySelectorAll('.dashboard-nav-item').forEach((link) => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 1024) setNavOpen(false);
            });
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && dashboardShell.classList.contains('is-nav-open')) {
                setNavOpen(false);
                openButton?.focus();
            }
        });
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 1024) setNavOpen(false);
        }, { passive: true });

        const applyCollapsed = (collapsed) => {
            dashboardShell.classList.toggle('is-collapsed', collapsed);
            collapseButton?.setAttribute('aria-expanded', String(!collapsed));
            collapseButton?.setAttribute('aria-label', collapsed ? 'সাইডবার বড় করুন' : 'সাইডবার ছোট করুন');
        };
        try {
            applyCollapsed(window.localStorage.getItem('alochok-dashboard-collapsed') === '1');
        } catch (error) {
            applyCollapsed(false);
        }
        collapseButton?.addEventListener('click', () => {
            const collapsed = !dashboardShell.classList.contains('is-collapsed');
            applyCollapsed(collapsed);
            try {
                window.localStorage.setItem('alochok-dashboard-collapsed', collapsed ? '1' : '0');
            } catch (error) {
                // Collapse still works for this page without storage.
            }
        });

        const accountMenu = dashboardShell.querySelector('[data-dashboard-account-menu]');
        document.addEventListener('click', (event) => {
            if (accountMenu?.open && !accountMenu.contains(event.target)) {
                accountMenu.open = false;
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && accountMenu?.open) {
                accountMenu.open = false;
                accountMenu.querySelector('summary')?.focus();
            }
        });

        // The booking calendar moved to its own page. Old links to
        // the dashboard's #calendar / #requests sections (saved
        // notifications, bookmarks) land on the new page instead.
        if (window.location.pathname.endsWith('/bokta/dashboard')
            && (window.location.hash === '#calendar' || window.location.hash === '#requests')) {
            window.location.replace(
                window.location.pathname.replace(/\/bokta\/dashboard$/, '/bokta/calendar')
                + window.location.hash
            );
        }

        // Calendar / requests share the booking-calendar page;
        // reflect the current hash in the sidebar active state.
        const sectionLinks = dashboardShell.querySelectorAll('[data-dashboard-nav]');
        const syncSectionActive = () => {
            const onCalendar = window.location.pathname.endsWith('/bokta/calendar');
            const onDashboard = window.location.pathname.endsWith('/bokta/dashboard');
            if (!onCalendar && !onDashboard) return;
            const key = onCalendar
                ? (window.location.hash === '#requests' ? 'requests' : 'calendar')
                : 'dashboard';
            sectionLinks.forEach((link) => {
                const active = link.dataset.dashboardNav === key;
                link.classList.toggle('is-active', active);
                if (active) link.setAttribute('aria-current', 'page');
                else link.removeAttribute('aria-current');
            });
        };
        window.addEventListener('hashchange', syncSectionActive);
        syncSectionActive();
    }


    // Copy-link share button (blog article page). Falls back to
    // selecting a temporary input where the Clipboard API is absent.
    document.querySelectorAll('[data-copy-link]').forEach((button) => {
        button.addEventListener('click', async () => {
            const url = button.dataset.copyLink || window.location.href;
            const label = button.querySelector('[data-copy-label]');
            const original = label?.textContent;
            try {
                await navigator.clipboard.writeText(url);
            } catch {
                const input = document.createElement('input');
                input.value = url;
                document.body.appendChild(input);
                input.select();
                document.execCommand('copy');
                input.remove();
            }
            if (label) {
                label.textContent = 'লিংক কপি হয়েছে';
                window.setTimeout(() => { label.textContent = original; }, 2000);
            }
        });
    });
});
