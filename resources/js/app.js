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

    // ---- Schedule calendar without full page refresh ----
    // Month links stay plain ?month= links (no-JS fallback). With
    // JS, clicking prev/next fetches only the calendar partial
    // (X-Calendar-Fragment) and swaps it in place; the URL is
    // updated with pushState and back/forward works via popstate.
    // Any failure falls back to the normal link navigation.
    // Day clicks and the speaker block/unblock form are handled
    // by delegation, so they keep working after every swap.
    const calendarWraps = document.querySelectorAll('[data-calendar-wrap]');
    const selectedDayClasses = ['ring-2', 'ring-emerald-700', 'ring-offset-1'];
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    const calendarSwapEl = (wrap) => wrap.querySelector('[data-calendar-swap]');
    const calendarLiveEl = (wrap) => wrap.querySelector('[data-calendar-live]');

    const announceCalendar = (wrap) => {
        const live = calendarLiveEl(wrap);
        const title = wrap.querySelector('[data-calendar-title]');
        if (live && title) {
            live.textContent = 'ক্যালেন্ডার: ' + title.textContent.trim();
        }
    };

    // Public profile: keep the chosen booking date ringed when
    // its month is shown again after navigation.
    const markSelectedBookDate = (wrap) => {
        const dateInput = document.querySelector('#booking-form input[name="date"]');
        if (!dateInput || !dateInput.value) return;
        wrap.querySelectorAll('[data-book-date]').forEach((link) => {
            const selected = link.getAttribute('data-book-date') === dateInput.value;
            selectedDayClasses.forEach((cls) => link.classList.toggle(cls, selected));
            if (selected) link.setAttribute('aria-current', 'date');
            else link.removeAttribute('aria-current');
        });
    };

    const setCalendarLoading = (wrap, loading) => {
        const swap = calendarSwapEl(wrap);
        if (!swap) return;
        if (loading) {
            // Lock the current height so the page does not jump
            // while the next month loads.
            swap.style.minHeight = swap.offsetHeight + 'px';
            swap.classList.add('opacity-60', 'pointer-events-none');
            if (!reducedMotion.matches) swap.classList.add('transition-opacity', 'duration-150');
            wrap.setAttribute('aria-busy', 'true');
        } else {
            swap.style.minHeight = '';
            swap.classList.remove('opacity-60', 'pointer-events-none', 'transition-opacity', 'duration-150');
            wrap.removeAttribute('aria-busy');
        }
    };

    const swapCalendarHtml = (wrap, html) => {
        const swap = calendarSwapEl(wrap);
        if (!swap) return false;
        swap.innerHTML = html;
        markSelectedBookDate(wrap);
        announceCalendar(wrap);
        return true;
    };

    const fetchCalendar = async (wrap, url) => {
        const response = await fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-Calendar-Fragment': '1',
                'Accept': 'text/html',
            },
            credentials: 'same-origin',
        });
        if (!response.ok) throw new Error('calendar fragment ' + response.status);
        const html = await response.text();
        // A redirect to login/dashboard would arrive as a full
        // page — never swap that into the calendar slot.
        if (!html.includes('data-calendar')) throw new Error('not a calendar fragment');
        return html;
    };

    let calendarRequestSeq = 0;
    const navigateCalendar = async (wrap, href, { push = true, focusDirection = null } = {}) => {
        const seq = ++calendarRequestSeq;
        setCalendarLoading(wrap, true);
        try {
            const html = await fetchCalendar(wrap, href);
            if (seq !== calendarRequestSeq) return; // a newer click won
            swapCalendarHtml(wrap, html);
            if (push) {
                window.history.pushState({ calendarMonth: true }, '', href);
            }
            // Keep keyboard focus sensible: same-direction button
            // when it still exists, otherwise the month heading.
            const focusTarget = (focusDirection
                && wrap.querySelector('[data-calendar-nav="' + focusDirection + '"]'))
                || wrap.querySelector('[data-calendar-title]');
            focusTarget?.focus({ preventScroll: true });
        } catch (error) {
            // Honest fallback: the plain link behaviour.
            window.location.href = href;
        } finally {
            if (seq === calendarRequestSeq) setCalendarLoading(wrap, false);
        }
    };

    calendarWraps.forEach((wrap) => {
        markSelectedBookDate(wrap);
        wrap.addEventListener('click', (event) => {
            const nav = event.target.closest('[data-calendar-nav]');
            if (nav && wrap.contains(nav)) {
                // Modified clicks (new tab etc.) keep native behaviour.
                if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
                event.preventDefault();
                navigateCalendar(wrap, nav.href, {
                    focusDirection: nav.getAttribute('data-calendar-nav'),
                });
                return;
            }

            // Public profile: free day -> fill the booking form date.
            const bookLink = event.target.closest('[data-book-date]');
            if (bookLink && wrap.contains(bookLink)) {
                const dateInput = document.querySelector('#booking-form input[name="date"]');
                if (dateInput) {
                    dateInput.value = bookLink.getAttribute('data-book-date');
                    dateInput.dispatchEvent(new Event('change', { bubbles: true }));
                    markSelectedBookDate(wrap);
                }
                return;
            }

            // Speaker calendar: free/blocked/imported day -> fill
            // the block/unblock form below. Booked/pending days
            // are plain links and need no JS.
            const day = event.target.closest('button[data-calendar-day]');
            if (day && wrap.contains(day)) {
                const form = document.getElementById('block-form');
                const dateInput = document.getElementById('block-date');
                const dateToInput = document.getElementById('block-date-to');
                const stateSelect = document.getElementById('blocked');
                if (!form || !dateInput || !stateSelect) return;
                dateInput.value = day.getAttribute('data-date');
                if (dateToInput) dateToInput.value = '';
                stateSelect.value = day.getAttribute('data-action') === 'unblock' ? '0' : '1';
                dateInput.dispatchEvent(new Event('change', { bubbles: true }));
                stateSelect.dispatchEvent(new Event('change', { bubbles: true }));

                wrap.querySelectorAll('button[data-calendar-day]').forEach((other) => {
                    selectedDayClasses.forEach((cls) => other.classList.remove(cls));
                    other.setAttribute('aria-pressed', 'false');
                });
                selectedDayClasses.forEach((cls) => day.classList.add(cls));
                day.setAttribute('aria-pressed', 'true');

                form.scrollIntoView({
                    behavior: reducedMotion.matches ? 'auto' : 'smooth',
                    block: 'center',
                });
                dateInput.focus({ preventScroll: true });
            }
        });
    });

    // Back/forward after AJAX month navigation: re-fetch the
    // month now in the URL without pushing a new entry.
    if (calendarWraps.length > 0) {
        window.addEventListener('popstate', () => {
            calendarWraps.forEach((wrap) => {
                const current = wrap.querySelector('[data-calendar]');
                const urlMonth = new URLSearchParams(window.location.search).get('month');
                if (current && urlMonth && current.getAttribute('data-calendar-month') === urlMonth) return;
                navigateCalendar(wrap, window.location.href, { push: false });
            });
        });
    }

    // Speaker block/unblock form via fetch: calendar + inline
    // Bengali result, no refresh, input kept on errors. Without
    // JS (or if fetch is unavailable) the normal POST runs.
    const blockForm = document.querySelector('form[data-block-form]');
    if (blockForm && calendarWraps.length > 0 && window.fetch) {
        const resultBox = document.querySelector('[data-calendar-result]');
        const showBlockResult = (message, ok) => {
            if (!resultBox) return;
            resultBox.textContent = message;
            resultBox.className = 'mt-3 rounded-xl border px-4 py-3 text-sm ' + (ok
                ? 'border-emerald-200 bg-emerald-50 text-emerald-900'
                : 'border-red-200 bg-red-50 text-red-900');
            resultBox.classList.remove('hidden');
        };

        blockForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const wrap = calendarWraps[0];
            const submitButton = blockForm.querySelector('button[type="submit"]');
            const formData = new FormData(blockForm);
            const currentMonth = wrap.querySelector('[data-calendar]')
                ?.getAttribute('data-calendar-month');
            if (currentMonth) formData.set('calendar_month', currentMonth);

            if (submitButton) submitButton.disabled = true;
            blockForm.setAttribute('aria-busy', 'true');
            setCalendarLoading(wrap, true);
            try {
                const response = await fetch(blockForm.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    credentials: 'same-origin',
                });
                const data = await response.json().catch(() => null);
                if (response.ok && data && data.calendar_html) {
                    swapCalendarHtml(wrap, data.calendar_html);
                    showBlockResult(data.message || 'ক্যালেন্ডার হালনাগাদ হয়েছে।', true);
                } else if (response.status === 422 && data && data.errors) {
                    const messages = Object.values(data.errors).flat();
                    showBlockResult(messages.join(' '), false);
                } else if (data && data.message) {
                    showBlockResult(data.message, false);
                } else {
                    showBlockResult('কাজটি করা যায়নি — পেজটি আবার লোড করে চেষ্টা করুন।', false);
                }
            } catch (error) {
                // Network failure: keep the typed input, let the
                // speaker retry — never silently resubmit.
                showBlockResult('সংযোগে সমস্যা হয়েছে — আবার চেষ্টা করুন। আপনার লেখা তথ্য ফর্মেই আছে।', false);
            } finally {
                if (submitButton) submitButton.disabled = false;
                blockForm.removeAttribute('aria-busy');
                setCalendarLoading(wrap, false);
            }
        });
    }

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
