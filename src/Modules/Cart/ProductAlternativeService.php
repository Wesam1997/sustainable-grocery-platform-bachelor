<?php
declare(strict_types=1);

final class ProductAlternativeService
{
    public function __construct(
        private mysqli $db,
        private CatalogServiceInterface $catalog
    ) {}

    /**
     * Find lower-impact alternatives for High-impact
     * products currently in the shopping cart.
     *
     * Alternatives remain visible even when they
     * have already been added to the cart.
     *
     * Each alternative is displayed only once,
     * even if it matches multiple original products.
     *
     * @param array $cart
     * @return array<int, array<int, array>>
     */
    public function getForCart(array $cart): array
    {
        if ($cart === []) {
            return [];
        }

        // Get all product IDs currently in the cart.
        $cartIds = array_values(array_unique(
            array_filter(
                array_map('intval', array_keys($cart)),
                static fn(int $id): bool => $id > 0
            )
        ));

        if ($cartIds === []) {
            return [];
        }

        $alternatives = [];

        // Track alternatives already displayed.
        // Prevent duplicates across different groups.
        $shownAlternativeIds = [];

        // Find mapped alternatives for each product.
        $stmt = $this->db->prepare(
            'SELECT alternative_product_id
             FROM product_alternatives
             WHERE original_product_id = ?'
        );

        if ($stmt === false) {
            return [];
        }

        try {
            foreach ($cartIds as $originalId) {

                // Get original product and climate signals.
                $original = $this->catalog->find($originalId);

                if ($original === null) {
                    continue;
                }

                $originalClimate =
                    $original['_sig']['co2'] ?? [];

                // Only High-impact products get suggestions.
                if (
                    (int)($originalClimate['rank'] ?? 0) !== 3
                ) {
                    continue;
                }

                // Climate impact in kg CO2e per kg.
                $originalPerKg = $this->validPerKg(
                    $originalClimate['per_kg'] ?? null
                );

                if ($originalPerKg === null) {
                    continue;
                }

                // Find alternative product IDs.
                $stmt->bind_param('i', $originalId);
                $stmt->execute();

                $result = $stmt->get_result();

                $alternativeIds = [];

                while ($link = $result->fetch_assoc()) {
                    $alternativeIds[] = (int)(
                        $link['alternative_product_id'] ?? 0
                    );
                }

                $result->free();

                $suggestions = [];

                foreach ($alternativeIds as $alternativeId) {

                    /*
                     * IMPORTANT:
                     *
                     * Do NOT hide an alternative just because
                     * it has already been added to the cart.
                     *
                     * The product should remain visible
                     * in the Lower-impact alternatives section.
                     */

                    // Skip invalid IDs, the original product,
                    // and alternatives already displayed
                    // in another suggestion group.
                    if (
                        $alternativeId <= 0
                        || $alternativeId === $originalId
                        || isset(
                            $shownAlternativeIds[$alternativeId]
                        )
                    ) {
                        continue;
                    }

                    // Get alternative with calculated
                    // climate signals.
                    $alternative = $this->catalog->find(
                        $alternativeId
                    );

                    if ($alternative === null) {
                        continue;
                    }

                    /*
                     * Do not filter using the "active" field.
                     *
                     * In this database, "active" contains
                     * a datetime value, not a boolean.
                     */

                    $climate =
                        $alternative['_sig']['co2'] ?? [];

                    // Alternative must have climate data.
                    if (
                        ($climate['available'] ?? false) !== true
                    ) {
                        continue;
                    }

                    $alternativePerKg = $this->validPerKg(
                        $climate['per_kg'] ?? null
                    );

                    // Alternative must have lower
                    // climate impact per kg.
                    if (
                        $alternativePerKg === null
                        || $alternativePerKg >= $originalPerKg
                    ) {
                        continue;
                    }

                    // Fields used by inkobLister.php.
                    $alternative['co2e_kg_per_kg'] =
                        $alternativePerKg;

                    $alternative['climate_rank'] =
                        (int)($climate['rank'] ?? 0);

                    $alternative['climate_label'] =
                        (string)($climate['label'] ?? 'Unknown');

                    // Calculate percentage reduction per kg.
                    $alternative['climate_reduction_percent'] =
                        $originalPerKg > 0
                            ? round(
                                (
                                    ($originalPerKg - $alternativePerKg)
                                    / $originalPerKg
                                ) * 100,
                                1
                            )
                            : 0.0;

                    /*
                     * Mark whether the alternative
                     * is already in the shopping cart.
                     *
                     * This does NOT hide the product.
                     */
                    $alternative['in_cart'] = in_array(
                        $alternativeId,
                        $cartIds,
                        true
                    );

                    // Store suggestion without duplicates
                    // within the same group.
                    $suggestions[$alternativeId] =
                        $alternative;
                }

                if ($suggestions === []) {
                    continue;
                }

                // Show the lowest-impact alternatives first.
                uasort(
                    $suggestions,
                    static fn(array $a, array $b): int =>
                        $a['co2e_kg_per_kg']
                        <=>
                        $b['co2e_kg_per_kg']
                );

                // Mark these alternatives as displayed
                // only after the group has been prepared.
                foreach (array_keys($suggestions) as $id) {
                    $shownAlternativeIds[$id] = true;
                }

                // Group alternatives by original product.
                $alternatives[$originalId] =
                    array_values($suggestions);
            }
        } finally {
            $stmt->close();
        }

        return $alternatives;
    }

    /**
     * Validate climate impact in kg CO2e/kg.
     */
    private function validPerKg(mixed $value): ?float
    {
        if (
            !is_numeric($value)
            || !is_finite((float)$value)
            || (float)$value < 0
        ) {
            return null;
        }

        return (float)$value;
    }
}
