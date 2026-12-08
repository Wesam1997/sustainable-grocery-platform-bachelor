<?php

declare(strict_types=1);

final class GreenPointsService
{
    public const REWARD_THRESHOLD = 400;
    public const DISCOUNT_PERCENT = 20;

    public function canRedeem(int $balance): bool
    {
        return $balance >= self::REWARD_THRESHOLD;
    }

    public function pointsRemaining(int $balance): int
    {
        return max(
            0,
            self::REWARD_THRESHOLD - $balance
        );
    }

    public function calculateDiscount(float $orderTotal): float
    {
        if (!is_finite($orderTotal) || $orderTotal < 0) {
            throw new InvalidArgumentException(
                'Order total cannot be negative.'
            );
        }

        return round(
            $orderTotal * self::DISCOUNT_PERCENT / 100,
            2
        );
    }
}
