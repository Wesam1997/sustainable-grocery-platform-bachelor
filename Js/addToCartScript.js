/* ==========================================
   FLASH FOOD - ADD TO CART
   ========================================== */

'use strict';

document.addEventListener('submit', async (event) => {
    const form = event.target;

    if (
        !(form instanceof HTMLFormElement) ||
        !form.matches('form.add-to-cart')
    ) {
        return;
    }

    event.preventDefault();

    const button = form.querySelector('button[type="submit"]');

    if (!button || button.disabled) {
        return;
    }

    const data = new FormData(form);
    data.set('ajax', '1');

    button.disabled = true;

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: data,
            headers: {
                Accept: 'application/json'
            }
        });

        const result = await response.json();

        if (!response.ok || result?.ok !== true) {
            throw new Error(
                result?.error || 'Could not add the item.'
            );
        }

        // Update cart count
        if (result.count !== undefined) {
            document.querySelectorAll('.cart-count').forEach((element) => {
                element.textContent = String(result.count);
            });
        }

        // Animate cart icon
        const cartIcon = document.getElementById('cart-icon');

        if (cartIcon) {
            cartIcon.classList.remove('is-shaking');
            void cartIcon.getBoundingClientRect();
            cartIcon.classList.add('is-shaking');

            cartIcon.addEventListener(
                'animationend',
                () => cartIcon.classList.remove('is-shaking'),
                { once: true }
            );
        }

        button.disabled = false;
    } catch (error) {
        button.disabled = false;

        alert(
            'Could not add the item to your cart: ' +
            error.message
        );
    }
});