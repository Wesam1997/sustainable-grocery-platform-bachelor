<?php
declare(strict_types=1);

require_once __DIR__ . '/../Api/auth.php';

$user = requireLogin();

$app = flashfood_application($conn);
$cartService = $app->cart();

$cart = $cartService->items();
$total = $cartService->total();
$count = $cartService->count();

function checkoutEscape(mixed $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Checkout | Flash Food</title>

    <link rel="stylesheet" href="../Style/HomeStyle.css">

    <link rel="stylesheet" href="../Style/Checkout.css">
</head>

<body>

<header class="checkout-header">
    <a class="brand" href="../Home/home.php">
        Flash Food
    </a>

    <a class="back-link"
       href="../Home/inkobLister.php">
        Back to cart
    </a>
</header>

<main class="checkout-container">

    <h1>Checkout</h1>

    <p class="subtitle">
        Review your order and complete your purchase.
    </p>

    <div id="checkout-content">

        <?php if (empty($cart)): ?>

            <div class="checkout-card empty">
                <h2>Your cart is empty</h2>

                <p>
                    Add products to your cart before checking out.
                </p>

                <a class="link-button"
                   href="../Home/home.php">
                    Continue shopping
                </a>
            </div>

        <?php else: ?>

            <div class="checkout-grid">

                <section class="checkout-card">

                    <h2>Delivery information</h2>

                    <form
                        id="checkout-form"
                        method="post"
                        action="../Api/place_order.php"
                    >
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= checkoutEscape(csrfToken()) ?>"
                        >

                        <div class="form-group">
                            <label for="delivery-name">
                                Full name
                            </label>

                            <input
                                id="delivery-name"
                                type="text"
                                value="<?= checkoutEscape(
                                    $user['name'] ?? ''
                                ) ?>"
                                readonly
                            >
                        </div>

                        <div class="form-group">
                            <label for="delivery-address">
                                Delivery address
                            </label>

                            <input
                                id="delivery-address"
                                type="text"
                                name="delivery_address"
                                placeholder="Street, postcode and city"
                                maxlength="255"
                                required
                            >
                        </div>

                        <div class="notice">
                            This is a simulated checkout
                            for the Flash Food prototype.
                            No real payment will be made.
                        </div>

                        <p
                            id="checkout-error"
                            class="error"
                            role="alert"
                            hidden
                        ></p>

                        <button
                            id="place-order-button"
                            class="checkout-button"
                            type="submit"
                        >
                            Place Order
                        </button>

                    </form>

                </section>

                <section class="checkout-card">

                    <h2>
                        Order summary
                        (<?= (int) $count ?> items)
                    </h2>

                    <?php foreach ($cart as $item): ?>

                        <div class="order-item">

                            <div>
                                <div class="item-title">
                                    <?= checkoutEscape(
                                        $item['title']
                                    ) ?>
                                </div>

                                <div class="item-quantity">
                                    Quantity:
                                    <?= (int) $item['qty'] ?>
                                </div>
                            </div>

                            <strong>
                                <?= number_format(
                                    (float) $item['price']
                                        * (int) $item['qty'],
                                    2,
                                    '.',
                                    ','
                                ) ?>
                                DKK
                            </strong>

                        </div>

                    <?php endforeach; ?>

                    <div class="order-total">
                        <span>Total</span>

                        <span>
                            <?= number_format(
                                $total,
                                2,
                                '.',
                                ','
                            ) ?>
                            DKK
                        </span>
                    </div>

                    <p class="subtitle">
                        Final prices are confirmed
                        when the order is placed.
                    </p>

                </section>

            </div>

        <?php endif; ?>

    </div>

</main>

<script>
const form = document.getElementById('checkout-form');

if (form) {
    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        const button =
            document.getElementById('place-order-button');

        const errorElement =
            document.getElementById('checkout-error');

        button.disabled = true;
        button.textContent = 'Placing order...';

        errorElement.hidden = true;
        errorElement.textContent = '';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin'
            });

            const result = await response.json();

            if (!response.ok || !result.ok) {
                throw new Error(
                    result.error || 'Checkout failed'
                );
            }

            const orderId = Number(result.order_id);

            if (!Number.isSafeInteger(orderId) || orderId <= 0) {
                throw new Error(
                    'Invalid order confirmation'
                );
            }

            document.getElementById('checkout-content')
                .innerHTML = `
                    <div class="success">
                        <h2>Order placed successfully!</h2>

                        <p>
                            Thank you for shopping
                            with Flash Food.
                        </p>

                        <p>
                            Your order number is
                            <strong>#${orderId}</strong>
                        </p>

                        <p>
                            No real payment was processed.
                        </p>

                        <a class="link-button"
                           href="../Home/home.php">
                            Continue shopping
                        </a>
                    </div>
                `;

        } catch (error) {
            errorElement.textContent =
                'Unable to place order: ' + error.message;

            errorElement.hidden = false;

            button.disabled = false;
            button.textContent = 'Place Order';
        }
    });
}
</script>

</body>
</html>
