/* ==========================================
   FLASH FOOD - SHARED ADD TO CART
   ========================================== */

(() => {
    'use strict';

    function updateCartCount(value) {
        if (value === undefined || value === null) {
            return;
        }

        const count = Number(value);

        if (Number.isInteger(count) && count >= 0) {
            document.querySelectorAll('.cart-count').forEach(counter => {
                counter.textContent = String(count);
            });
        }
    }

    function animateCartIcon() {
        const icon = document.getElementById('cart-icon');

        if (!icon || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        icon.classList.remove('is-shaking');
        void icon.offsetWidth;
        icon.classList.add('is-shaking');

        icon.addEventListener('animationend', () => {
            icon.classList.remove('is-shaking');
        }, { once: true });
    }

    function clearMessage(message) {
        if (message) {
            message.textContent = '';
            message.hidden = true;
            delete message.dataset.state;
        }
    }

    function showError(message, error) {
        if (!message) {
            alert('Could not add the item to your cart: ' + error.message);
            return;
        }

        message.hidden = false;
        message.dataset.state = 'error';

        if (error instanceof SyntaxError) {
            message.textContent =
                'The server returned an unexpected response. Check your cart before trying again.';
        } else if (error instanceof TypeError) {
            message.textContent =
                'Connection problem. Check your cart before trying again.';
        } else {
            message.textContent = error instanceof Error
                ? error.message
                : 'Could not add the product. Please try again.';
        }
    }

    // Only opt-in AJAX forms are handled here. Normal cart/wishlist forms
    // keep their own submission flows.
    document.addEventListener('submit', async event => {
        const form = event.target;

        if (
            !(form instanceof HTMLFormElement) ||
            !form.matches('form[data-ajax-cart]') ||
            event.defaultPrevented
        ) {
            return;
        }

        event.preventDefault();

        const button = form.querySelector('button[type="submit"]');

        if (!button || button.disabled) {
            return;
        }

        const message = form.querySelector('[data-cart-message]');
        button.disabled = true;
        clearMessage(message);

        try {
            const body = new FormData(form);
            body.set('ajax', '1');

            const response = await fetch(form.action, {
                method: 'POST',
                body,
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json'
                }
            });

            const data = await response.json();

            if (!response.ok || data?.ok !== true) {
                throw new Error(
                    data?.message ||
                    data?.error ||
                    (message
                        ? 'Could not add the product. Please try again.'
                        : 'Could not add the item.')
                );
            }

            updateCartCount(data.count);
            animateCartIcon();
        } catch (error) {
            showError(message, error);
        } finally {
            button.disabled = false;
        }
    });
})();
