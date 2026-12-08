<?php
declare(strict_types=1);

require_once __DIR__ . '/../Api/auth.php';

header('Cache-Control: no-store');

$user = currentUser();

if (!$user) {
    header('Location: ../Login/login.php', true, 303);
    exit;
}

$app = flashfood_application($conn);
$userId = (int) ($user['id'] ?? 0);
$cartCount = $app->cart()->count();

$profileName = (string) ($user['name'] ?? 'Shopper');
$profileEmail = (string) ($user['email'] ?? '');

$savedFavorites = $app->favorites()->items();
$savedFavoriteIds = array_map(
    'intval',
    array_keys($savedFavorites)
);

$climateImpact = [
    'total_orders' => 0,
    'known_orders' => 0,
    'unknown_orders' => 0,
    'known_co2e_kg' => 0.0,
    'complete' => false,
];

$climateSavings = [
    'available' => false,
    'saved_kg' => null,
    'driving_km' => null,
    'method_note' => null,
];

$greenPoints = [
    'available' => false,
    'total_points' => null,
    'next_milestone' => null,
    'progress_percent' => null,
    'points_to_next' => null,
];

$recentOrders = [];
$ordersLoaded = false;

if ($userId > 0) {
    $orderHistory = $app->orderHistory();

    $climateImpact = $orderHistory->getClimateImpact($userId);

    $totalPoints = $orderHistory->getGreenPoints($userId);
    $rewardThreshold = GreenPointsService::REWARD_THRESHOLD;

    $greenPoints = [
        'available' => true,
        'total_points' => $totalPoints,
        'next_milestone' => $rewardThreshold,
        'progress_percent' => $rewardThreshold > 0
            ? min(
                100,
                round(($totalPoints / $rewardThreshold) * 100, 1)
            )
            : 0,
        'points_to_next' => $app
            ->greenPoints()
            ->pointsRemaining($totalPoints),
    ];

    $recentOrders = $orderHistory->getRecentOrders($userId, 5);
    $ordersLoaded = true;
}

function profileEscape(mixed $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

$profileCssVersion = filemtime(
    __DIR__ . '/../Style/profil.css'
);

$componentsCssVersion = filemtime(
    __DIR__ . '/../Style/profile-components.css'
);

$profileJsVersion = filemtime(
    __DIR__ . '/../Js/profile.js'
);

$cartJsVersion = filemtime(
    __DIR__ . '/../Js/addToCartScript.js'
);

$favoritesJsVersion = filemtime(
    __DIR__ . '/../Js/AddToFav.js'
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | Flash Food</title>

    <link
        rel="stylesheet"
        href="../Style/profil.css?v=<?= $profileCssVersion ?>">

    <link
        rel="stylesheet"
        href="../Style/profile-components.css?v=<?= $componentsCssVersion ?>">
</head>

<body>

    <?php require __DIR__ . '/partials/profile-header.php'; ?>

    <main class="profile-page" id="overview">
        <div class="page-intro">
            <h1>My Profile</h1>
            <p>
                Manage your account and follow
                your sustainable shopping journey.
            </p>
        </div>

        <div class="profile-layout">
            <?php require __DIR__ . '/partials/profile-sidebar.php'; ?>

            <div class="content-column">
                <?php require __DIR__ . '/partials/profile-welcome.php'; ?>
                <?php require __DIR__ . '/partials/personal-details.php'; ?>
                <?php require __DIR__ . '/partials/climate-impact.php'; ?>
                <?php require __DIR__ . '/partials/green-points.php'; ?>
                <?php require __DIR__ . '/partials/recent-orders.php'; ?>
            </div>
        </div>
    </main>

    <script>
        window.flashFoodSavedIds = <?= json_encode(
            $savedFavoriteIds,
            JSON_HEX_TAG |
            JSON_HEX_AMP |
            JSON_HEX_APOS |
            JSON_HEX_QUOT
        ) ?>;
    </script>

    <script
        src="../Js/addToCartScript.js?v=<?= $cartJsVersion ?>"
        defer
    ></script>

    <script
        src="../Js/AddToFav.js?v=<?= $favoritesJsVersion ?>"
        defer
    ></script>

    <script
        src="../Js/profile.js?v=<?= $profileJsVersion ?>"
        defer
    ></script>
</body>
</html>