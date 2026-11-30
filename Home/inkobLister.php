<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Modules/Cart/CartController.php';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Shopping Cart | Flash Food</title>

    <link rel="stylesheet"
          href="../Style/CartStyle.css?v=20261130-5">

    <script src="../Js/cart.js" defer></script>
</head>

<body>

<!-- HEADER -->
<header class="site-header">
    <div class="topbar">

        <a class="brand" href="./home.php">
            <span class="brand-mark"
                  aria-hidden="true"></span>
            <span>Flash Food</span>
        </a>

        <nav class="main-nav"
             aria-label="Main navigation">
            <a class="nav-link" href="./home.php">
                Home
            </a>
            <a class="nav-link" href="./home.php#about">
                About us
            </a>
        </nav>

        <div class="header-actions">

            <a class="header-link"
               href="./fav.php"
               id="wishlist-link"
               aria-label="Wishlist">

                <svg class="header-action-icon"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">
                    <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"/>
                </svg>
                <span>Wishlist</span>
            </a>

            <a class="header-link"
               href="./inkobLister.php"
               id="cart-link"
               aria-label="Cart">

                <svg class="header-action-icon"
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

                <span>Cart</span>
                <span class="cart-count">
                    <?= (int) $count ?>
                </span>
            </a>

            <a class="header-link"
               href="../profil/profil.php"
               id="profile-link"
               aria-label="Profile">

                <svg class="header-action-icon"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">
                    <circle cx="12" cy="8" r="4"/>
                    <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
                </svg>

                <span>
                    <?php if ($loggedInUser !== null): ?>
                        Hi, <?= cartEscape(
                            $loggedInUser['name'] ?? ''
                        ) ?>
                    <?php else: ?>
                        Profile
                    <?php endif; ?>
                </span>
            </a>

        </div>
    </div>
</header>

<!-- SHOPPING CART -->
<main class="page">

    <a class="back" href="./home.php">
        ← Continue shopping
    </a>

    <div class="page-heading">
        <div>
            <h1>Your shopping cart</h1>
            <p>
                Review your items and their climate impact.
            </p>
        </div>

        <span class="item-count">
            <?= (int) $count ?>
            <?= $count === 1 ? 'item' : 'items' ?>
        </span>
    </div>

    <?php if ($cart === []): ?>

        <!-- EMPTY CART -->
        <section class="empty-state">
            <div class="empty-icon" aria-hidden="true">
                🛒
            </div>

            <h2>Your cart is empty</h2>
            <p>Discover products and start shopping.</p>

            <a class="primary-button" href="./home.php">
                Explore products
            </a>
        </section>

    <?php else: ?>

        <div class="cart-layout">

            <!-- LEFT: CART PRODUCTS -->
            <section class="cart-items"
                     aria-label="Cart products">

                <?php foreach ($summary['lines'] as $item): ?>

                    <?php
                    $imageUrl = cartImageUrl(
                        (string) ($item['image'] ?? '')
                    );

                    $itemClass = match (
                        (int) ($item['rank'] ?? 0)
                    ) {
                        1 => 'low',
                        2 => 'medium',
                        3 => 'high',
                        default => 'unknown'
                    };
                    ?>

                    <article class="product-card">

                        <!-- Product image -->
                        <a class="product-visual"
                           href="product.php?id=<?= (int) $item['id'] ?>"
                           aria-label="View <?= cartEscape(
                               $item['title']
                           ) ?>">

                            <?php if ($imageUrl !== null): ?>
                                <img
                                    src="<?= cartEscape($imageUrl) ?>"
                                    alt="<?= cartEscape($item['title']) ?>"
                                    loading="lazy">
                            <?php else: ?>
                                <span class="product-placeholder"
                                      aria-hidden="true">
                                    ✳
                                </span>
                            <?php endif; ?>
                        </a>

                        <!-- Product details -->
                        <div class="product-info">

                            <h2>
                                <?= cartEscape($item['title']) ?>
                            </h2>

                            <p class="unit-price">
                                <?= cartEscape(
                                    cartMoney(
                                        (float) $item['price']
                                    )
                                ) ?>
                                / item
                            </p>

                            <?php if (
                                (int) ($item['rank'] ?? 0) > 0
                            ): ?>

                                <span class="climate-tag climate-<?= $itemClass ?>">

                                    <svg viewBox="0 0 24 24"
                                         fill="currentColor"
                                         aria-hidden="true">
                                        <path d="M20.5 3.5C12.3 3 6 6.1 4.2 12c-1.2 3.9.8 7.5 4.4 8.3 5.6 1.2 11.5-3.4 11.9-16.8ZM6.3 18.8c2.3-3.9 5.4-6.7 9.5-9.1-3.3 3.2-5.7 6.3-7.3 10.1l-2.2-1Z"/>
                                    </svg>

                                    <?= cartEscape(
                                        $item['label'] ?? 'Unknown'
                                    ) ?>
                                    climate impact
                                </span>

                            <?php else: ?>

                                <span class="climate-tag climate-unknown">
                                    Climate category unavailable
                                </span>

                            <?php endif; ?>

                            <p class="climate-detail">
                                <?php if (
                                    ($item['co2e_line'] ?? null) !== null
                                ): ?>

                                    <?= number_format(
                                        (float) $item['co2e_line'],
                                        2,
                                        '.',
                                        ''
                                    ) ?>
                                    kg CO₂e for
                                    <?= (int) $item['qty'] ?>
                                    <?= (int) $item['qty'] === 1
                                        ? 'item'
                                        : 'items' ?>

                                <?php else: ?>

                                    Climate total unavailable
                                    for this item

                                <?php endif; ?>
                            </p>

                        </div>

                        <!-- Product actions -->
                        <div class="product-actions">

                            <strong class="line-price">
                                <?= cartEscape(
                                    cartMoney(
                                        (float) $item['price']
                                        * (int) $item['qty']
                                    )
                                ) ?>
                            </strong>

                            <!-- Update quantity -->
                            <form class="quantity-form"
                                  method="post"
                                  action="inkobLister.php">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= cartEscape(
                                           csrfToken()
                                       ) ?>">

                                <input type="hidden"
                                       name="update_id"
                                       value="<?= (int) $item['id'] ?>">

                                <label class="visually-hidden"
                                       for="qty-<?= (int) $item['id'] ?>">
                                    Quantity for
                                    <?= cartEscape($item['title']) ?>
                                </label>

                                <input
                                    id="qty-<?= (int) $item['id'] ?>"
                                    name="qty"
                                    type="number"
                                    min="1"
                                    max="99"
                                    value="<?= (int) $item['qty'] ?>"
                                    required>

                                <button type="submit"
                                        class="small-button">
                                    Update
                                </button>
                            </form>

                            <!-- Remove product -->
                            <form method="post"
                                  action="inkobLister.php">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= cartEscape(
                                           csrfToken()
                                       ) ?>">

                                <input type="hidden"
                                       name="remove_id"
                                       value="<?= (int) $item['id'] ?>">

                                <button type="submit"
                                        class="remove-button">
                                    Remove
                                </button>
                            </form>

                        </div>
                    </article>

                <?php endforeach; ?>


                <!-- LOWER-IMPACT ALTERNATIVES -->
                <?php if ($alternatives !== []): ?>

                    <section class="alternatives-section"
                             aria-labelledby="alternatives-title">

                        <div class="alternatives-heading">
                            <h2 id="alternatives-title">
                                Lower-impact alternatives
                            </h2>

                            <p>
                                Consider a product with a lower
                                climate impact. Your original items
                                stay in the cart unless you remove them.
                            </p>

                            <p class="alternative-points-message">
                                🌿 Make your cart Low Climate Impact
                                and earn 20 Green Points after checkout.
                            </p>
                        </div>

                        <?php foreach (
                            $alternatives as $originalId => $suggestedProducts
                        ): ?>

                            <?php
                            $originalTitle = 'your high-impact product';

                            foreach ($summary['lines'] as $cartLine) {
                                if (
                                    (int) $cartLine['id']
                                    === (int) $originalId
                                ) {
                                    $originalTitle = (string)
                                        $cartLine['title'];
                                    break;
                                }
                            }
                            ?>

                            <div class="alternatives-group">

                                <h3>
                                    Alternatives to
                                    <?= cartEscape($originalTitle) ?>
                                </h3>

                                <div class="alternatives-grid">

                                    <?php foreach (
                                        $suggestedProducts as $alternative
                                    ): ?>

                                        <?php
                                        $alternativeImage = cartImageUrl(
                                            (string) (
                                                $alternative['image'] ?? ''
                                            )
                                        );
                                        ?>

                                        <article class="card">

                                            <a class="product-visual"
                                               href="product.php?id=<?= (int) $alternative['id'] ?>">

                                                <?php if (
                                                    $alternativeImage !== null
                                                ): ?>

                                                    <img
                                                        src="<?= cartEscape(
                                                            $alternativeImage
                                                        ) ?>"
                                                        class="product-image"
                                                        alt="<?= cartEscape(
                                                            $alternative['title']
                                                        ) ?>"
                                                        loading="lazy">

                                                <?php else: ?>

                                                    <span aria-hidden="true">
                                                        ✳
                                                    </span>

                                                <?php endif; ?>
                                            </a>

                                            <div class="product-content alternative-product-content">

                                                <h4 class="product-title-row">
                                                    <a class="product-name-link" href="product.php?id=<?= (int) $alternative['id'] ?>"><?= cartEscape(
                                                        $alternative['title']
                                                    ) ?>
                                                    </a>
                                                </h4>

                                                <p class="price">
                                                    <?= number_format(
                                                        (float) $alternative['price'],
                                                        2,
                                                        ',',
                                                        '.'
                                                    ) ?> kr.
                                                </p>

                                                <div class="climate-summary">
                                                    <span class="climate-label">
                                                        <span class="impact-dot" aria-hidden="true"></span>
                                                        Climate impact
                                                    </span>
                                                    <div class="home-climate-value">
                                                        <strong><?= number_format((float) $alternative['co2e_kg_per_kg'], 2, ',', '.') ?> kg CO₂e <span class="climate-unit">kg CO₂e per kg</span></strong>
                                                    </div>
                                                </div>

                                                <?php if (!empty($alternative['in_cart'])): ?>
                                                    <div class="home-add-to-cart">
                                                        <button type="button" class="apply-button" aria-label="Already added to cart" title="Already added to cart" disabled>✓</button>
                                                    </div>
                                                <?php else: ?>
                                                    <form class="home-add-to-cart" method="post"
                                                          action="inkobLister.php">
                                                        <input type="hidden"
                                                               name="csrf_token"
                                                               value="<?= cartEscape(csrfToken()) ?>">
                                                        <input type="hidden"
                                                               name="action"
                                                               value="add_alternative">
                                                        <input type="hidden"
                                                               name="alternative_id"
                                                               value="<?= (int) $alternative['id'] ?>">
                                                        <button type="submit"
                                                                class="apply-button"
                                                                aria-label="Add <?= cartEscape($alternative['title']) ?> to cart"
                                                                title="Add to cart">
                                                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                                                <path d="M3 3h2l3 12h11l2-8H6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                                                                <circle cx="9" cy="20" r="1.3" fill="currentColor" />
                                                                <circle cx="18" cy="20" r="1.3" fill="currentColor" />
                                                            </svg>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>

                                            </div>
                                        </article>

                                    <?php endforeach; ?>

                                </div>
                            </div>

                        <?php endforeach; ?>

                    </section>

                <?php endif; ?>


                <!-- CLEAR CART -->
                <form method="post"
                      action="inkobLister.php"
                      class="clear-form">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= cartEscape(
                               csrfToken()
                           ) ?>">

                    <input type="hidden"
                           name="action"
                           value="clear">

                    <button type="submit"
                            class="clear-button"
                            data-confirm-clear>
                        Clear cart
                    </button>
                </form>

            </section>


            <!-- RIGHT: ORDER AND CLIMATE SUMMARY -->
            <aside class="summary-column">

                <!-- ORDER SUMMARY -->
                <section class="summary-card">

                    <h2>Order summary</h2>

                    <div class="summary-row">
                        <span>
                            Items (<?= (int) $count ?>)
                        </span>

                        <span>
                            <?= cartEscape(
                                cartMoney((float) $total)
                            ) ?>
                        </span>
                    </div>

                    <div class="summary-total">
                        <span>Total</span>

                        <strong>
                            <?= cartEscape(
                                cartMoney((float) $total)
                            ) ?>
                        </strong>
                    </div>

                    <a class="primary-button checkout-button"
                       href="../Checkout/checkout.php">
                        Proceed to Checkout
                        <span aria-hidden="true">→</span>
                    </a>

                    <p class="checkout-note">
                        Simulated checkout — no real payment.
                    </p>
                </section>


                <!-- CLIMATE CHALLENGE -->

<?php if ($challengeVisible): ?>

    <section class="summary-card climate-challenge"
             aria-labelledby="climate-challenge-title">

        <div class="challenge-heading">
            <div>
                <p class="challenge-eyebrow">
                    YOUR CLIMATE CHALLENGE
                </p>
                <h2 id="climate-challenge-title">
                    Make your cart Low Impact
                </h2>
            </div>

            <span class="challenge-reward">
                +<?= (int) $challengeBonusPoints ?> points
            </span>
        </div>

        <?php if (!$classificationComplete): ?>

            <p class="challenge-description">
                Some products are missing climate information.
                Your progress cannot be calculated yet.
            </p>

        <?php elseif ($challengeCompleted): ?>

            <p class="challenge-status challenge-success">
                ✓ Low impact reached!
            </p>

            <p class="challenge-description">
                Your cart has Low Climate Impact.
                Complete your purchase to earn 20 Green Points.
            </p>

            <p class="challenge-footer">
                Complete your purchase to earn
                <?= (int) $challengeBonusPoints ?>
                bonus points.
            </p>

        <?php else: ?>

            <p class="challenge-description">
                Reduce your cart’s average climate impact to
                Low to qualify for 20 Green Points after checkout.
            </p>

            <div class="challenge-progress">
                <span>Current impact</span>

                <strong class="challenge-impact climate-<?= cartEscape(
                    $cartClimateClass
                ) ?>">
                    <?= number_format(
                        (float) $averagePerKg,
                        2,
                        '.',
                        ''
                    ) ?>
                    kg CO₂e/kg
                </strong>
            </div>

            <div class="challenge-progress">
                <span>Low-impact target</span>

                <strong class="challenge-target">
                    ≤ <?= number_format(
                        $challengeTargetPerKg,
                        2,
                        '.',
                        ''
                    ) ?>
                    kg CO₂e/kg
                </strong>
            </div>

            <?php if ($challengeRemainingPerKg !== null): ?>

                <p class="challenge-remaining">
                    Reduce by
                    <strong>
                        <?= number_format(
                            (float) $challengeRemainingPerKg,
                            2,
                            '.',
                            ''
                        ) ?>
                        kg CO₂e/kg
                    </strong>
                    to reach your goal.
                </p>

            <?php endif; ?>

            <p class="challenge-footer">
                +<?= (int) $challengeBonusPoints ?>
                bonus points after successful checkout.
            </p>

        <?php endif; ?>

    </section>

<?php endif; ?>

                <section class="summary-card climate-card">

                    <div class="climate-heading">

                        <svg class="climate-leaf"
                             viewBox="0 0 24 24"
                             fill="currentColor"
                             aria-hidden="true">
                            <path d="M20.5 3.5C12.3 3 6 6.1 4.2 12c-1.2 3.9.8 7.5 4.4 8.3 5.6 1.2 11.5-3.4 11.9-16.8ZM6.3 18.8c2.3-3.9 5.4-6.7 9.5-9.1-3.3 3.2-5.7 6.3-7.3 10.1l-2.2-1Z"/>
                        </svg>

                        <h2>
                            Your cart's climate footprint
                        </h2>
                    </div>

                    <!-- Total emissions -->
                    <?php if (
                        ($summary['known_count'] ?? 0) > 0
                    ): ?>

                        <div class="footprint-number">

                            <?= number_format(
                                (float) $summary['known_total'],
                                2,
                                '.',
                                ''
                            ) ?>

                            <small>kg CO₂e</small>
                        </div>

                        <?php if (
                            !($summary['complete'] ?? false)
                        ): ?>

                            <p class="footprint-note">
                                Partial estimate — some items
                                have no climate total.
                            </p>

                        <?php endif; ?>

                    <?php else: ?>

                        <p class="footprint-note">
                            Climate total is unavailable
                            for these items.
                        </p>

                    <?php endif; ?>


                    <!-- Driving comparison -->
                    <?php if ($car !== null): ?>

                        <div class="car-comparison climate-<?= cartEscape(
                            $cartClimateClass
                        ) ?>">

                            <svg class="car-icon"
                                 viewBox="0 0 48 32"
                                 fill="none"
                                 aria-hidden="true">

                                <path
                                    d="M8 13 12 5h23l5 8 4 3v10H4V16l4-3Z"
                                    stroke="currentColor"
                                    stroke-width="2.6"
                                    stroke-linejoin="round"/>

                                <path
                                    d="M13 13h22l-3-6H16l-3 6Z"
                                    fill="currentColor"
                                    opacity=".25"/>

                                <circle cx="12"
                                        cy="26"
                                        r="4"
                                        fill="currentColor"/>

                                <circle cx="36"
                                        cy="26"
                                        r="4"
                                        fill="currentColor"/>
                            </svg>

                            <div class="comparison-copy">
                                <span>
                                    Equivalent to driving about
                                </span>

                                <strong>
                                    <?= number_format(
                                        (float) $car['value'],
                                        1,
                                        '.',
                                        ''
                                    ) ?>
                                    km
                                </strong>

                                <span>
                                    in a car<?= (
                                        $car['is_example'] ?? false
                                    ) ? ' (illustrative)' : '' ?>.
                                </span>
                            </div>

                            <details class="comparison-details">

                                <summary
                                    aria-label="How is the driving comparison calculated?">
                                    ⓘ
                                </summary>

                                <div class="comparison-popover">

                                    <?php if (
                                        isset($car['factor'])
                                        && is_numeric($car['factor'])
                                    ): ?>

                                        Calculated using

                                        <?= number_format(
                                            (float) $car['factor'],
                                            5,
                                            '.',
                                            ''
                                        ) ?>

                                        kg CO₂e per km.

                                    <?php endif; ?>

                                    <?php if (
                                        is_array(
                                            $car['source'] ?? null
                                        )
                                        && !empty(
                                            $car['source']['title']
                                        )
                                    ): ?>

                                        Source:
                                        <?= cartEscape(
                                            $car['source']['title']
                                        ) ?>.

                                    <?php endif; ?>

                                    <?php if (
                                        !($summary['complete'] ?? false)
                                    ): ?>

                                        Only items with available
                                        climate totals are included.

                                    <?php endif; ?>

                                </div>
                            </details>

                        </div>

                    <?php endif; ?>


                    <!-- Average impact per kg -->
                    <div class="cart-average-impact">

                        <div class="cart-average-heading">

                            <span>
                                Average climate impact per kg
                            </span>

                            <span class="climate-tag climate-<?= cartEscape(
                                $cartClimateClass
                            ) ?>">
                                <?= cartEscape(
                                    $cartClimateLabel
                                ) ?>
                            </span>

                        </div>

                        <?php if (
                            $averagePerKg !== null
                        ): ?>

                            <div class="cart-average-value">

                                <strong>
                                    <?= number_format(
                                        (float) $averagePerKg,
                                        2,
                                        '.',
                                        ''
                                    ) ?>
                                </strong>

                                <span>
                                    kg CO₂e/kg
                                </span>
                            </div>

                            <?php if (
                                !$classificationComplete
                            ): ?>

                                <p class="cart-average-note">
                                    Partial classification —
                                    only products with known
                                    climate impact and weight
                                    are included.
                                </p>

                            <?php endif; ?>

                        <?php else: ?>

                            <p class="cart-average-note">
                                Average climate impact is
                                unavailable because product
                                weight or climate data is missing.
                            </p>

                        <?php endif; ?>

                    </div>


                    <!-- Climate category breakdown -->
                    <div class="breakdown"
                         aria-label="Number of cart items by climate category">

                        <?php foreach (
                            [
                                'low' => 'Low-impact items',
                                'medium' => 'Medium-impact items',
                                'high' => 'High-impact items'
                            ] as $key => $label
                        ): ?>

                            <div class="breakdown-row">

                                <span class="dot <?= $key ?>"
                                      aria-hidden="true"></span>

                                <span>
                                    <?= cartEscape($label) ?>
                                </span>

                                <strong>
                                    <?= (int) (
                                        $summary['breakdown'][$key] ?? 0
                                    ) ?>
                                </strong>

                            </div>

                        <?php endforeach; ?>

                        <?php if (
                            ($summary['breakdown']['unknown'] ?? 0) > 0
                        ): ?>

                            <div class="breakdown-row">

                                <span class="dot unknown"
                                      aria-hidden="true"></span>

                                <span>
                                    Unclassified items
                                </span>

                                <strong>
                                    <?= (int) $summary['breakdown']['unknown'] ?>
                                </strong>

                            </div>

                        <?php endif; ?>

                    </div>


                    <!-- Missing climate information -->
                    <?php if (
                        ($summary['unknown_count'] ?? 0) > 0
                    ): ?>

                        <p class="data-note">

                            <?= (int) $summary['unknown_count'] ?>

                            item(s) excluded from the CO₂e
                            total because a valid per-item
                            estimate is unavailable.
                        </p>

                    <?php endif; ?>

                </section>

            </aside>
        </div>

    <?php endif; ?>

</main>

</body>
</html>
