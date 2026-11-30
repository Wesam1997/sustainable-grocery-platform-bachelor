/* ==========================================
   FLASH FOOD - HOME.JS
   ========================================== */

(() => {
    'use strict';

    /* ==========================================
       1. PRICE AND WEIGHT SLIDERS
       ========================================== */

    function setupSingleRange(inputId, labelId) {
        const input = document.getElementById(inputId);
        const label = document.getElementById(labelId);

        if (!input || !label) {
            return;
        }

        if (input.dataset.flashRangeReady === 'true') {
            return;
        }

        input.dataset.flashRangeReady = 'true';

        function update() {
            const minimum = Number(input.min);
            const maximum = Number(input.max);
            const value = Number(input.value);
            const total = maximum - minimum;

            const progress = total > 0
                ? ((value - minimum) / total) * 100
                : 0;

            input.style.setProperty('--progress', `${progress}%`);
            label.textContent = String(value);
        }

        input.addEventListener('input', update);

        input.form?.addEventListener('reset', () => {
            setTimeout(update, 0);
        });

        update();
    }

    /* ==========================================
       2. SLIDE-IN FILTER DRAWER
       ========================================== */

    function setupFilterIcon() {
        const button = document.getElementById('home-filter-toggle');
        const filter = document.getElementById('product-filters');
        const sidebar = document.querySelector('.catalog-sidebar');
        const backdrop = document.getElementById('filter-backdrop');
        const closeButton = document.getElementById('close-filters');
        const layout = document.querySelector('.catalog-layout');

        if (
            !button ||
            !filter ||
            !sidebar ||
            !backdrop ||
            !closeButton ||
            !layout
        ) {
            return;
        }

        if (button.dataset.flashFilterReady === 'true') {
            return;
        }

        button.dataset.flashFilterReady = 'true';

        function sync() {
            const isOpen = filter.open;

            sidebar.hidden = !isOpen;
            backdrop.hidden = !isOpen;

            document.body.classList.toggle(
                'filter-drawer-open',
                isOpen
            );

            layout.classList.toggle(
                'filters-closed',
                !isOpen
            );

            button.setAttribute(
                'aria-expanded',
                String(isOpen)
            );

            button.setAttribute(
                'aria-label',
                isOpen ? 'Close filters' : 'Open filters'
            );

            button.title = isOpen
                ? 'Close filters'
                : 'Open filters';
        }

        function setOpen(isOpen, moveFocus = true) {
            filter.open = isOpen;
            sync();

            if (!moveFocus) {
                return;
            }

            if (isOpen) {
                closeButton.focus({ preventScroll: true });
            } else {
                button.focus({ preventScroll: true });
            }
        }

        button.addEventListener('click', () => {
            setOpen(!filter.open);
        });

        closeButton.addEventListener('click', () => {
            setOpen(false);
        });

        backdrop.addEventListener('click', () => {
            setOpen(false);
        });

        filter.addEventListener('toggle', sync);

        document.addEventListener('keydown', event => {
            if (!filter.open) {
                return;
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                setOpen(false);
                return;
            }

            if (event.key !== 'Tab') {
                return;
            }

            const focusable = Array.from(
                sidebar.querySelectorAll(
                    'button:not([disabled]), ' +
                    'a[href], ' +
                    'input:not([disabled]), ' +
                    'select:not([disabled]), ' +
                    '[tabindex]:not([tabindex="-1"])'
                )
            ).filter(element => element.getClientRects().length > 0);

            if (focusable.length === 0) {
                event.preventDefault();
                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (!sidebar.contains(document.activeElement)) {
                event.preventDefault();
                first.focus();
                return;
            }

            if (
                event.shiftKey &&
                document.activeElement === first
            ) {
                event.preventDefault();
                last.focus();
                return;
            }

            if (
                !event.shiftKey &&
                document.activeElement === last
            ) {
                event.preventDefault();
                first.focus();
            }
        });

        layout.classList.add('filters-enhanced');
        setOpen(false, false);
    }

    /* ==========================================
       3. CLIMATE INFORMATION TOOLTIPS
       ========================================== */

    function setupClimateHover() {
        let active = null;
        let closeTimer = null;

        function hide() {
            clearTimeout(closeTimer);

            if (!active) {
                return;
            }

            active.tooltip.hidden = true;

            active.button.setAttribute(
                'aria-expanded',
                'false'
            );

            active.pinned = false;
            active = null;
        }

        function position() {
            if (!active) {
                return;
            }

            const rect = active.button.getBoundingClientRect();
            const tooltip = active.tooltip;

            const left = Math.max(
                16,
                Math.min(
                    rect.right - tooltip.offsetWidth,
                    window.innerWidth - tooltip.offsetWidth - 16
                )
            );

            const above = rect.top - tooltip.offsetHeight - 8;
            const top = above >= 16
                ? above
                : rect.bottom + 8;

            tooltip.style.left = `${left}px`;

            tooltip.style.top = `${
                Math.max(
                    16,
                    Math.min(
                        top,
                        window.innerHeight - tooltip.offsetHeight - 16
                    )
                )
            }px`;
        }

        function show(item) {
            clearTimeout(closeTimer);

            if (active !== item) {
                hide();
            }

            active = item;
            item.tooltip.hidden = false;

            item.button.setAttribute(
                'aria-expanded',
                'true'
            );

            position();
        }

        function scheduleHide(item) {
            clearTimeout(closeTimer);

            closeTimer = setTimeout(() => {
                if (
                    active === item &&
                    !item.pinned &&
                    !item.hovered &&
                    document.activeElement !== item.button
                ) {
                    hide();
                }
            }, 150);
        }

        document.querySelectorAll('.home-climate-help').forEach(help => {
            if (help.dataset.flashClimateReady === 'true') {
                return;
            }

            const button = help.querySelector(
                '.home-climate-help-button'
            );

            const tooltip = help.querySelector(
                '.home-climate-tooltip'
            );

            if (!button || !tooltip) {
                return;
            }

            help.dataset.flashClimateReady = 'true';

            const item = {
                button,
                tooltip,
                hovered: false,
                pinned: false
            };

            /*
             * Move the tooltip outside the card.
             * This prevents overflow:hidden from cutting it off.
             */
            document.body.append(tooltip);

            [help, tooltip].forEach(target => {
                target.addEventListener('pointerenter', event => {
                    if (event.pointerType === 'touch') {
                        return;
                    }

                    item.hovered = true;
                    show(item);
                });

                target.addEventListener('pointerleave', event => {
                    if (event.pointerType === 'touch') {
                        return;
                    }

                    item.hovered = false;
                    scheduleHide(item);
                });
            });

            button.addEventListener('focus', () => {
                show(item);
            });

            button.addEventListener('blur', () => {
                scheduleHide(item);
            });

            button.addEventListener('click', () => {
                if (active === item && item.pinned) {
                    hide();
                } else {
                    show(item);
                    item.pinned = true;
                }
            });
        });

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && active) {
                event.preventDefault();
                hide();
            }
        });

        document.addEventListener('pointerdown', event => {
            if (
                active &&
                !active.button.contains(event.target) &&
                !active.tooltip.contains(event.target)
            ) {
                hide();
            }
        });

        window.addEventListener('resize', position);
        window.addEventListener('scroll', position, true);
    }

    /* ==========================================
       4. ADD TO CART
       ========================================== */

    function setupAddToCart() {
        document.querySelectorAll('.home-add-to-cart').forEach(form => {
            if (form.dataset.flashCartReady === 'true') {
                return;
            }

            const button = form.querySelector(
                'button[type="submit"]'
            );

            const message = form.querySelector(
                '.home-cart-message'
            );

            if (!button || !message) {
                return;
            }

            form.dataset.flashCartReady = 'true';

            form.addEventListener('submit', async event => {
                event.preventDefault();

                if (form.dataset.busy === 'true') {
                    return;
                }

                form.dataset.busy = 'true';
                button.disabled = true;

                // Hide any previous message while adding the item.
                message.textContent = '';
                message.hidden = true;
                delete message.dataset.state;

                const body = new FormData(form);
                body.set('ajax', '1');

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body,
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json'
                        }
                    });

                    const data = await response.json();

                    if (!response.ok || data.ok !== true) {
                        throw new Error(
                            data.message ||
                            data.error ||
                            'Could not add the product. Please try again.'
                        );
                    }

                    /* UPDATE CART COUNT */

                    if (
                        data.count !== undefined &&
                        data.count !== null
                    ) {
                        const count = Number(data.count);

                        if (Number.isInteger(count) && count >= 0) {
                            document
                                .querySelectorAll('.cart-count')
                                .forEach(counter => {
                                    counter.textContent = String(count);
                                });
                        }
                    }

                    /* CART ICON ANIMATION */

                    const icon = document.getElementById('cart-icon');

                    const reducedMotion = window.matchMedia(
                        '(prefers-reduced-motion: reduce)'
                    ).matches;

                    if (icon && !reducedMotion) {
                        icon.classList.remove('is-shaking');

                        // Restart the animation.
                        void icon.offsetWidth;

                        icon.classList.add('is-shaking');

                        icon.addEventListener(
                            'animationend',
                            () => {
                                icon.classList.remove('is-shaking');
                            },
                            { once: true }
                        );
                    }

                    // No success message is shown.
                } catch (error) {
                    message.hidden = false;
                    message.dataset.state = 'error';

                    if (error instanceof SyntaxError) {
                        message.textContent =
                            'The server returned an unexpected response. Check your cart before trying again.';
                    } else if (error instanceof TypeError) {
                        message.textContent =
                            'Connection problem. Check your cart before trying again.';
                    } else {
                        message.textContent =
                            error instanceof Error
                                ? error.message
                                : 'Could not add the product. Please try again.';
                    }
                } finally {
                    form.dataset.busy = 'false';
                    button.disabled = false;
                }
            });
        });
    }

    /* ==========================================
       5. INITIALIZE HOME PAGE
       ========================================== */

    function initialize() {
        setupFilterIcon();

        setupSingleRange(
            'priceMax',
            'priceMaxLabel'
        );

        setupSingleRange(
            'weightMax',
            'weightMaxLabel'
        );

        setupClimateHover();
        setupAddToCart();
    }

    /* ==========================================
       6. WAIT FOR DOM
       ========================================== */

    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded',
            initialize,
            { once: true }
        );
    } else {
        initialize();
    }
})();