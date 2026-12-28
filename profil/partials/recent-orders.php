<?php
declare(strict_types=1);

/**
 * Flash Food - Recent Purchases
 *
 * Groups actual purchases by date.
 * Displays products, quantities, prices and CO2e.
 *
 * Data is provided by OrderHistoryService.
 * No database queries are performed here.
 */

$recentOrders = $recentOrders ?? [];
$ordersLoaded = $ordersLoaded ?? false;

$dateGroups = [];

if ($ordersLoaded && is_array($recentOrders)) {

    foreach ($recentOrders as $order) {

        if (!is_array($order)) {
            continue;
        }

        $orderId = filter_var(
            $order['id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $createdAt = $order['created_at'] ?? null;
        $total = $order['total'] ?? null;

        if (
            $orderId === false
            || !is_string($createdAt)
            || !is_numeric($total)
            || !is_finite((float) $total)
            || (float) $total < 0
        ) {
            continue;
        }

        try {
            $date = new DateTimeImmutable($createdAt);
        } catch (Exception $e) {
            continue;
        }

        $dateKey = $date->format('Y-m-d');

        if (!isset($dateGroups[$dateKey])) {
            $dateGroups[$dateKey] = [
                'date' => $date->format('d/m/Y'),
                'orders' => [],
            ];
        }

        $dateGroups[$dateKey]['orders'][] = [
            'id' => (int) $orderId,
            'time' => $date->format('H:i'),
            'total' => (float) $total,
            'total_co2e_kg' =>
                $order['total_co2e_kg'] ?? null,
            'status' => (string) ($order['status'] ?? ''),
            'items' => is_array($order['items'] ?? null)
                ? $order['items']
                : [],
        ];
    }
}

// Newest purchase dates first.
krsort($dateGroups);

?>

<section
    class="card orders-card"
    id="recent-orders"
    aria-labelledby="recent-orders-title"
>

    <div class="section-heading">
        <div class="section-title">

            <span class="section-icon" aria-hidden="true">
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                >
                    <path d="M4 8h16l-1.5 12h-13L4 8Z"/>
                    <path d="M8 9V6a4 4 0 0 1 8 0v3"/>
                </svg>
            </span>

            <h2 id="recent-orders-title">
                Recent purchases
            </h2>

        </div>

        <p class="section-description">
            Select a date to see what you purchased.
        </p>
    </div>

    <?php if (!$ordersLoaded): ?>

        <div class="orders-empty">
            <h3>Purchase history is unavailable</h3>
            <p>Please try again later.</p>
        </div>

    <?php elseif ($dateGroups === []): ?>

        <div class="orders-empty">
            <h3>No purchases yet</h3>

            <p>
                Your purchases will appear here
                after you complete your first order.
            </p>

            <a
                href="../Home/home.php"
                class="shop-button"
            >
                Explore products
            </a>
        </div>

    <?php else: ?>

        <div class="purchase-date-list">

            <?php foreach ($dateGroups as $dateKey => $group): ?>

                <details class="purchase-date-group">

                    <summary class="purchase-date-summary">

                        <span class="purchase-date-heading">
                            <strong>
                                <?= profileEscape($group['date']) ?>
                            </strong>

                            <small>
                                <?= count($group['orders']) ?>
                                <?= count($group['orders']) === 1
                                    ? 'order'
                                    : 'orders' ?>
                            </small>
                        </span>

                    </summary>

                    <div class="purchase-date-content">

                        <?php foreach ($group['orders'] as $order): ?>

                            <article class="purchase-order">

                                <div class="purchase-order-header">
                                    <div>
                                        <strong>
                                            Order #<?= profileEscape(
                                                $order['id']
                                            ) ?>
                                        </strong>

                                        <small>
                                            <?= profileEscape(
                                                $order['time']
                                            ) ?>
                                        </small>
                                    </div>
                                </div>

                                <?php if ($order['items'] === []): ?>

                                    <p class="purchase-no-items">
                                        Product details are unavailable
                                        for this order.
                                    </p>

                                <?php else: ?>

                                    <ul class="purchase-product-list">

                                        <?php foreach ($order['items'] as $item): ?>

                                            <?php
                                            $productId = filter_var(
                                                $item['product_id'] ?? null,
                                                FILTER_VALIDATE_INT,
                                                [
                                                    'options' => [
                                                        'min_range' => 1,
                                                    ],
                                                ]
                                            );

                                            $imageFilename = basename(
                                                str_replace(
                                                    '\\',
                                                    '/',
                                                    trim(
                                                        (string) (
                                                            $item['image'] ?? ''
                                                        )
                                                    )
                                                )
                                            );

                                            $imageUrl = (
                                                $imageFilename !== ''
                                                && $imageFilename !== '.'
                                                && $imageFilename !== '..'
                                            )
                                                ? '../Style/Images/products/' .
                                                    rawurlencode($imageFilename)
                                                : null;

                                            $quantity = max(
                                                1,
                                                (int) (
                                                    $item['quantity'] ?? 1
                                                )
                                            );

                                            $climateRank = (int) (
                                                $item['climate_rank'] ?? 0
                                            );

                                            $climateLabels = [
                                                1 => 'Low climate impact',
                                                2 => 'Medium climate impact',
                                                3 => 'High climate impact',
                                            ];

                                            $climateClasses = [
                                                1 => 'low',
                                                2 => 'medium',
                                                3 => 'high',
                                            ];

                                            $itemCo2e =
                                                $item['co2e_kg'] ?? null;

                                            $itemCo2eValid =
                                                is_numeric($itemCo2e)
                                                && is_finite(
                                                    (float) $itemCo2e
                                                )
                                                && (float) $itemCo2e >= 0;
                                            ?>

                                            <li class="purchase-product">

                                                <div class="purchase-product-image">
                                                    <?php if ($imageUrl !== null): ?>
                                                        <img
                                                            src="<?= profileEscape($imageUrl) ?>"
                                                            alt="<?= profileEscape($item['title'] ?? 'Product') ?>"
                                                            loading="lazy">
                                                    <?php else: ?>
                                                        <span aria-hidden="true">🛒</span>
                                                    <?php endif; ?>
                                                </div>

                                                <div class="purchase-product-info">

                                                    <strong>
                                                        <?= profileEscape(
                                                            $item['title'] ?? 'Product'
                                                        ) ?>
                                                    </strong>

                                                    <span class="purchase-product-price">
                                                        <?= profileEscape(
                                                            number_format(
                                                                (float) (
                                                                    $item['unit_price'] ?? 0
                                                                ),
                                                                2,
                                                                ',',
                                                                '.'
                                                            )
                                                        ) ?> kr. / item
                                                    </span>

                                                    <small>
                                                        <?= $quantity ?>
                                                        <?= $quantity === 1
                                                            ? 'item'
                                                            : 'items' ?>

                                                        <?php if ($itemCo2eValid): ?>
                                                            · <?= profileEscape(
                                                                number_format(
                                                                    (float) $itemCo2e,
                                                                    3,
                                                                    '.',
                                                                    ','
                                                                )
                                                            ) ?> kg CO₂e
                                                        <?php endif; ?>
                                                    </small>

                                                    <?php if (
                                                        isset(
                                                            $climateLabels[
                                                                $climateRank
                                                            ]
                                                        )
                                                    ): ?>
                                                        <span class="purchase-climate-tag purchase-climate-<?= $climateClasses[$climateRank] ?>">
                                                            <?= profileEscape(
                                                                $climateLabels[$climateRank]
                                                            ) ?>
                                                        </span>
                                                    <?php endif; ?>

                                                </div>

                                                <div class="purchase-product-actions">

                                                    <?php if (is_int($productId)): ?>

                                                        <form
                                                            class="cart-form add-to-cart purchase-action-form"
                                                            data-ajax-cart
                                                            action="../Api/add_to_cart.php"
                                                            method="post">

                                                            <input
                                                                type="hidden"
                                                                name="product_id"
                                                                value="<?= $productId ?>">

                                                            <input
                                                                type="hidden"
                                                                name="qty"
                                                                value="<?= $quantity ?>">

                                                            <input
                                                                type="hidden"
                                                                name="csrf_token"
                                                                value="<?= profileEscape(csrfToken()) ?>">

                                                            <button
                                                                class="purchase-icon-button"
                                                                type="submit"
                                                                title="Buy again"
                                                                aria-label="Buy <?= profileEscape($item['title'] ?? 'product') ?> again">

                                                                <svg
                                                                    viewBox="0 0 24 24"
                                                                    fill="none"
                                                                    stroke="currentColor"
                                                                    stroke-width="1.8"
                                                                    stroke-linecap="round"
                                                                    stroke-linejoin="round"
                                                                    aria-hidden="true">
                                                                    <path d="M3 3h2l3 12h11l2-8H6"/>
                                                                    <circle cx="9" cy="20" r="1"/>
                                                                    <circle cx="18" cy="20" r="1"/>
                                                                </svg>
                                                            </button>
                                                        </form>

                                                        <form
                                                            class="add-to-fav purchase-action-form"
                                                            action="../Api/AddFav.php"
                                                            method="post">

                                                            <input
                                                                type="hidden"
                                                                name="product_id"
                                                                value="<?= $productId ?>">

                                                            <input
                                                                type="hidden"
                                                                name="csrf_token"
                                                                value="<?= profileEscape(csrfToken()) ?>">

                                                            <input
                                                                type="hidden"
                                                                name="wishlist_action"
                                                                value="add">

                                                            <button
                                                                class="purchase-icon-button purchase-favorite-button"
                                                                type="submit"
                                                                aria-pressed="false"
                                                                aria-label="Add <?= profileEscape($item['title'] ?? 'product') ?> to favorites"
                                                                title="Add to favorites">

                                                                <svg
                                                                    viewBox="0 0 24 24"
                                                                    fill="none"
                                                                    stroke="currentColor"
                                                                    stroke-width="1.8"
                                                                    stroke-linecap="round"
                                                                    stroke-linejoin="round"
                                                                    aria-hidden="true">
                                                                    <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"/>
                                                                </svg>
                                                            </button>
                                                        </form>

                                                    <?php endif; ?>

                                                </div>

                                            </li>

                                        <?php endforeach; ?>

                                    </ul>

                                <?php endif; ?>

                            </article>

                        <?php endforeach; ?>

                    </div>

                </details>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</section>