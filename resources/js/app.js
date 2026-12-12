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

    // Speaker directory filters: one canonical value for the fields
    // mirrored in the quick search and sidebar, dynamic subjects,
    // searchable districts and the responsive filter drawer.
    const directoryForm = document.querySelector('[data-directory-filters]');
    if (directoryForm) {
        const toggle = directoryForm.querySelector('[data-filter-toggle]');
        const openLabels = directoryForm.querySelectorAll('[data-filter-open]');
        const closeLabels = directoryForm.querySelectorAll('[data-filter-close]');
        const categoryInputs = [...directoryForm.querySelectorAll('[data-category-filter]')];
        const topicInputs = [...directoryForm.querySelectorAll('[data-topic-filter]')];
        const topicGroups = [...directoryForm.querySelectorAll('[data-topic-group]')];

        const updateActiveCount = () => {
            const q = directoryForm.querySelector('[data-filter-q]')?.value.trim();
            const categories = categoryInputs.filter((input) => input.checked).length;
            const topics = new Set(topicInputs.filter((input) => input.checked).map((input) => input.value)).size;
            const district = directoryForm.querySelector('[data-sync-target="district"]:checked')?.value;
            const fee = directoryForm.querySelector('[data-sync-target="fee"]:checked')?.value;
            const division = directoryForm.querySelector('[data-filter-division]')?.value;
            const online = directoryForm.querySelector('[data-filter-online]')?.checked;
            const date = directoryForm.querySelector('[data-sync-target="date"]')?.value;
            const count = [q, district, fee, division, online, date].filter(Boolean).length + categories + topics;
            directoryForm.querySelectorAll('[data-active-filter-count]').forEach((el) => {
                el.textContent = String(count);
            });
        };

        const syncMirroredField = (key, value) => {
            directoryForm.querySelectorAll(`[data-sync-source="${key}"]`).forEach((input) => {
                input.value = value;
            });
            directoryForm.querySelectorAll(`[data-sync-target="${key}"]`).forEach((input) => {
                if (input.type === 'radio') {
                    input.checked = input.value === value;
                } else {
                    input.value = value;
                }
            });
            updateActiveCount();
        };

        directoryForm.querySelectorAll('[data-sync-source]').forEach((input) => {
            input.addEventListener('change', () => syncMirroredField(input.dataset.syncSource, input.value));
            input.addEventListener('input', () => syncMirroredField(input.dataset.syncSource, input.value));
        });
        directoryForm.querySelectorAll('[data-sync-target]').forEach((input) => {
            input.addEventListener('change', () => syncMirroredField(input.dataset.syncTarget, input.value));
            input.addEventListener('input', () => syncMirroredField(input.dataset.syncTarget, input.value));
        });

        const updateTopicGroups = () => {
            const selected = categoryInputs.filter((input) => input.checked).map((input) => input.value);
            topicGroups.forEach((group) => {
                group.classList.toggle('hidden', selected.length > 0 && !selected.includes(group.dataset.topicGroup));
            });

            const visibleTopicValues = new Set(
                topicGroups
                    .filter((group) => !group.classList.contains('hidden'))
                    .flatMap((group) => [...group.querySelectorAll('[data-topic-filter]')].map((input) => input.value))
            );
            topicInputs.forEach((input) => {
                if (input.checked && !visibleTopicValues.has(input.value)) {
                    input.checked = false;
                }
            });
            updateActiveCount();
        };

        categoryInputs.forEach((input) => input.addEventListener('change', updateTopicGroups));
        topicInputs.forEach((input) => {
            input.addEventListener('change', () => {
                // A few topic keys exist in more than one category;
                // keep every copy of the same key in the same state.
                topicInputs
                    .filter((other) => other.value === input.value)
                    .forEach((other) => { other.checked = input.checked; });
                updateActiveCount();
            });
        });

        const districtSearch = directoryForm.querySelector('[data-district-search]');
        if (districtSearch) {
            const options = [...directoryForm.querySelectorAll('[data-district-option]')];
            const empty = directoryForm.querySelector('[data-district-empty]');
            districtSearch.addEventListener('input', () => {
                const term = districtSearch.value.trim().toLocaleLowerCase();
                let visibleDistricts = 0;
                options.forEach((option) => {
                    const matches = term === '' || option.dataset.searchText.includes(term);
                    option.classList.toggle('hidden', !matches);
                    const input = option.querySelector('input');
                    if (matches && input?.value) visibleDistricts += 1;
                });
                empty?.classList.toggle('hidden', visibleDistricts > 0);
            });
        }

        const syncDrawerState = () => {
            const open = Boolean(toggle?.checked);
            openLabels.forEach((label) => label.setAttribute('aria-expanded', String(open)));
            document.body.style.overflow = open && window.innerWidth < 1024 ? 'hidden' : '';
        };

        [...openLabels, ...closeLabels].forEach((label) => {
            label.tabIndex = 0;
            label.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    label.click();
                }
            });
        });
        toggle?.addEventListener('change', () => {
            syncDrawerState();
            if (toggle.checked && window.innerWidth < 1024) {
                closeLabels[0]?.focus();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && toggle?.checked) {
                toggle.checked = false;
                syncDrawerState();
                openLabels[0]?.focus();
            }
        });
        window.addEventListener('resize', syncDrawerState, { passive: true });

        directoryForm.querySelector('[data-filter-q]')?.addEventListener('input', updateActiveCount);
        directoryForm.querySelector('[data-filter-division]')?.addEventListener('change', updateActiveCount);
        directoryForm.querySelector('[data-filter-online]')?.addEventListener('change', updateActiveCount);

        directoryForm.addEventListener('submit', () => {
            // District/fee/date are mirrored for convenience; submit
            // only the sidebar's canonical controls.
            directoryForm.querySelectorAll('[data-duplicate-filter]').forEach((input) => {
                input.disabled = true;
            });
        });

        updateTopicGroups();
        syncDrawerState();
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
