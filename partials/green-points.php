<?php
declare(strict_types=1);

/**
 * Flash Food - Green Points Component
 *
 * Displays:
 * - Available Green Points balance
 * - Progress towards 400 points
 * - Climate Challenge reward rules
 *
 * Green Points:
 * - 20 points per completed Low Impact order
 * - No individual product points
 * - 400 points = 20% discount
 *
 * Points are calculated and stored at checkout.
 * This component only displays the data.
 */

$greenPoints = $greenPoints ?? [
    'available' => false,
    'total_points' => null,
    'next_milestone' => null,
    'progress_percent' => null,
    'points_to_next' => null,
];

/*
 * Validate incoming data.
 */
$pointsAvailable =
    ($greenPoints['available'] ?? false) === true
    && isset(
        $greenPoints['total_points'],
        $greenPoints['next_milestone'],
        $greenPoints['progress_percent'],
        $greenPoints['points_to_next']
    )
    && is_int($greenPoints['total_points'])
    && is_int($greenPoints['next_milestone'])
    && is_numeric($greenPoints['progress_percent'])
    && is_int($greenPoints['points_to_next'])
    && $greenPoints['total_points'] >= 0
    && $greenPoints['next_milestone'] > 0
    && $greenPoints['points_to_next'] >= 0
    && is_finite(
        (float) $greenPoints['progress_percent']
    )
    && (float) $greenPoints['progress_percent'] >= 0
    && (float) $greenPoints['progress_percent'] <= 100;

/*
 * Prepare display values.
 */
$totalPoints = $pointsAvailable
    ? (int) $greenPoints['total_points']
    : null;

$progressPercent = $pointsAvailable
    ? (float) $greenPoints['progress_percent']
    : 0.0;

$pointsToNext = $pointsAvailable
    ? (int) $greenPoints['points_to_next']
    : null;

$nextMilestone = $pointsAvailable
    ? (int) $greenPoints['next_milestone']
    : null;
?>

<section
    class="card rewards-card"
    id="green-points"
    aria-labelledby="green-points-title"
>

    <div class="rewards-head">

        <span class="rewards-icon" aria-hidden="true">
            <svg
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <path d="M8 21h8M12 17v4"/>
                <path d="M7 3h10v7a5 5 0 0 1-10 0V3Z"/>
                <path d="M7 5H4v3a4 4 0 0 0 4 4"/>
                <path d="M17 5h3v3a4 4 0 0 1-4 4"/>
            </svg>
        </span>

        <div>
            <h2 id="green-points-title">
                Your Green Points
            </h2>

            <p>
                Earn rewards by choosing
                lower-impact shopping baskets.
            </p>
        </div>

    </div>

    <?php if ($pointsAvailable): ?>

        <!-- AVAILABLE BALANCE -->

        <div class="rewards-status">

            <strong>
                <?= number_format($totalPoints) ?>
                points
            </strong>

            <span>
                Your available Green Points balance
            </span>

        </div>

        <!-- PROGRESS TO REWARD -->

        <div class="rewards-progress">

            <div class="progress-labels">

                <span>
                    Progress to your next reward
                </span>

                <strong>
                    <?= number_format($nextMilestone) ?>
                    points
                </strong>

            </div>

            <div
                class="progress-track"
                role="progressbar"
                aria-label="Green Points progress"
                aria-valuemin="0"
                aria-valuemax="100"
                aria-valuenow="<?= (int) round($progressPercent) ?>"
            >
                <div
                    class="progress-fill"
                    style="--progress-width: <?= profileEscape(
                        number_format(
                            $progressPercent,
                            2,
                            '.',
                            ''
                        )
                    ) ?>%;"
                ></div>
            </div>

            <p class="progress-description">

                <?php if ($pointsToNext > 0): ?>

                    Earn
                    <strong>
                        <?= number_format($pointsToNext) ?>
                    </strong>
                    more points to unlock
                    a 20% discount.

                <?php else: ?>

                    You've reached 400 Green Points!
                    Your 20% discount will be
                    applied automatically at checkout.

                <?php endif; ?>

            </p>

        </div>

    <?php else: ?>

        <!-- DATA UNAVAILABLE -->

        <div class="rewards-status">

            <strong>
                Points unavailable
            </strong>

            <span>
                Your Green Points balance
                could not be displayed.
            </span>

        </div>

    <?php endif; ?>

    <!-- HOW TO EARN POINTS -->

    <div class="rewards-info">

        <h3>
            How to earn Green Points
        </h3>

        <p>
            Complete an order with an overall
            Low Climate Impact and earn
            <strong>20 Green Points</strong>.
        </p>

        <p>
            Your cart must have complete climate
            information and an average impact
            of no more than
            <strong>1.80 kg CO₂e/kg</strong>.
        </p>

        <p>
            Points are added only after
            successful checkout.
            Medium and High Impact orders
            do not earn points.
        </p>

        <p>
            Collect <strong>400 Green Points</strong>
            to receive an automatic
            <strong>20% discount</strong>
            on a future order.
        </p>

    </div>

</section>
