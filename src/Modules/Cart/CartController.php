<?php
declare(strict_types=1);

/**
 * Flash Food - Cart Controller
 *
 * Prepares the shopping cart page and handles POST actions.
 * Included by Home/inkobLister.php.
 *
 * Green Points rules:
 * - A complete Low Climate Impact cart qualifies for 20 points.
 * - The cart does not need to have been High Impact before.
 * - No points are awarded when adding products.
 * - Points are awarded only after successful checkout.
 * - OrderService and MysqliOrderRepository handle rewards.
 */

require_once __DIR__ . '/../../../Api/auth.php';
require_once __DIR__ . '/CartClimateSummaryService.php';
require_once __DIR__ . '/ProductAlternativeService.php';

/*
 * Application services.
 */
$app = flashfood_application($conn);

$cartService = $app->cart();

$climateSummaryService = new CartClimateSummaryService(
    $app->catalog(),
    $app->metrics()
);

/*
 * Handle cart actions.
 */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {

    requireCsrf();

    /*
     * Add a lower-impact alternative.
     *
     * The original product remains in the cart.
     */
    if (($_POST['action'] ?? '') === 'add_alternative') {

        $id = filter_var(
            $_POST['alternative_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $id !== false
            && $id !== null
            && $id > 0
        ) {
            $cartService->add($id, 1);
        }

    /*
     * Remove a product.
     */
    } elseif (isset($_POST['remove_id'])) {

        $id = filter_var(
            $_POST['remove_id'],
            FILTER_VALIDATE_INT
        );

        if (
            $id !== false
            && $id !== null
            && $id > 0
        ) {
            $cartService->remove($id);
        }

    /*
     * Update product quantity.
     */
    } elseif (
        isset($_POST['update_id'], $_POST['qty'])
    ) {

        $id = filter_var(
            $_POST['update_id'],
            FILTER_VALIDATE_INT
        );

        $qty = filter_var(
            $_POST['qty'],
            FILTER_VALIDATE_INT
        );

        if (
            $id !== false
            && $id !== null
            && $id > 0
            && $qty !== false
            && $qty !== null
            && $qty >= 1
            && $qty <= 99
        ) {
            $cartService->update($id, $qty);
        }

    /*
     * Clear the entire cart.
     */
    } elseif (
        ($_POST['action'] ?? '') === 'clear'
    ) {

        $cartService->clear();
    }

    /*
     * Prevent duplicate POST submissions.
     */
    header(
        'Location: inkobLister.php',
        true,
        303
    );

    exit;
}

/*
 * Current user and cart information.
 */
$loggedInUser = currentUser();

$cart = $cartService->items();

$count = $cartService->count();

$total = $cartService->total();

/*
 * Calculate climate information
 * for the entire shopping cart.
 */
$summary = $climateSummaryService->summarize(
    $cart
);

/*
 * Overall cart climate classification.
 */
$cartClimateClass = (string) (
    $summary['cart_climate_class']
    ?? 'unknown'
);

if (
    !in_array(
        $cartClimateClass,
        ['low', 'medium', 'high', 'unknown'],
        true
    )
) {
    $cartClimateClass = 'unknown';
}

$cartClimateLabel = match ($cartClimateClass) {
    'low' => 'Low climate impact',
    'medium' => 'Medium climate impact',
    'high' => 'High climate impact',
    default => 'Climate category unavailable'
};

/*
 * Weighted average CO2e per kg.
 */
$averagePerKg = $summary['average_per_kg'] ?? null;

/*
 * Climate data must be available
 * for the entire cart.
 */
$classificationComplete = (
    $summary['classification_complete']
    ?? false
) === true;

/*
 * GREEN POINTS CHALLENGE
 *
 * Every completed Low Climate Impact order
 * earns 20 Green Points.
 *
 * Requirements:
 * - Cart is not empty.
 * - Climate classification is complete.
 * - Overall cart category is Low.
 * - Weighted average is at most
 *   1.80 kg CO2e per kg.
 *
 * The challenge is only displayed here.
 * No points are awarded in this controller.
 */

/*
 * Display challenge for every non-empty cart.
 */
$challengeVisible = ($cart !== []);

/*
 * Low Impact threshold.
 */
$challengeTargetPerKg = (float) (
    $summary['challenge_low_target_per_kg']
    ?? CO2_LOW_MAX
);

/*
 * Check whether the cart qualifies.
 */
$challengeCompleted = (
    $challengeVisible
    && $classificationComplete
    && $cartClimateClass === 'low'
    && is_numeric($averagePerKg)
    && is_finite((float) $averagePerKg)
    && (float) $averagePerKg >= 0
    && (float) $averagePerKg <= 1.80
);

/*
 * Points available after checkout.
 */
$challengeBonusPoints = 20;

/*
 * Calculate how much the cart needs
 * to improve to reach Low Impact.
 */
$challengeRemainingPerKg =
    $summary['challenge_remaining_per_kg']
    ?? null;

/*
 * Ensure the remaining value is valid.
 */
if (
    $challengeRemainingPerKg !== null
    && (
        !is_numeric($challengeRemainingPerKg)
        || !is_finite(
            (float) $challengeRemainingPerKg
        )
    )
) {
    $challengeRemainingPerKg = null;
}

/*
 * Lower-impact product alternatives.
 *
 * ProductAlternativeService is responsible
 * for selecting and deduplicating alternatives.
 *
 * Already-added alternatives may remain visible,
 * provided the service returns them with
 * in_cart = true.
 */
$alternatives = (
    new ProductAlternativeService(
        $conn,
        $app->catalog()
    )
)->getForCart($cart);

/*
 * Car comparison data.
 */
$car = $summary['car_comparison'] ?? null;

/*
 * Helper: Escape HTML output.
 */
function cartEscape(mixed $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

/*
 * Helper: Format prices.
 */
function cartMoney(float $amount): string
{
    return number_format(
        $amount,
        2,
        '.',
        ','
    ) . ' DKK';
}

/*
 * Helper: Build product image URL.
 */
function cartImageUrl(string $filename): ?string
{
    $filename = basename(
        str_replace(
            '\\',
            '/',
            trim($filename)
        )
    );

    if (
        $filename === ''
        || $filename === '.'
        || $filename === '..'
    ) {
        return null;
    }

    return '../Style/Images/products/'
        . rawurlencode($filename);
}
