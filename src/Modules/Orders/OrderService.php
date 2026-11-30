<?php
declare(strict_types=1);

require_once __DIR__ . '/../../Contracts/CartServiceInterface.php';
require_once __DIR__ . '/../../Contracts/OrderRepositoryInterface.php';
require_once __DIR__ . '/../Cart/CartClimateSummaryService.php';

final class OrderService
{
    public function __construct(
        private CartServiceInterface $cart,
        private OrderRepositoryInterface $orders,
        private ?CartClimateSummaryService $climateSummary = null,
        private ?GreenPointsService $greenPoints = null
    ) {}

    public function checkout(int $userId, string $address): int
    {
        if ($userId <= 0) {
            throw new InvalidArgumentException('invalid_user');
        }

        $address = trim($address);

        if ($address === '') {
            throw new InvalidArgumentException('address_required');
        }

        if ($this->orders instanceof MysqliOrderRepository) {

            if ($this->climateSummary === null) {
                return $this->orders->placeActiveCart(
                    $userId,
                    $address
                );
            }

            return $this->orders->placeActiveCart(
                $userId,
                $address,
                function (array $lines): array {

                    $cart = [];

                    foreach ($lines as $line) {
                        $productId = (int) $line['product_id'];

                        $cart[$productId] = [
                            'qty' => (int) $line['quantity'],
                            'title' => (string) $line['title'],
                            'price' => (float) $line['unit_price']
                        ];
                    }

                    // Calculate climate impact for the cart.
                    $summary = $this->climateSummary->summarize(
                        $cart
                    );

                    // Individual product Green Points
                    // have been removed.
                    //
                    // The 20-point Climate Challenge reward
                    // must be awarded once per eligible order
                    // in the order repository.

                    foreach ($summary['lines'] as &$item) {
                        $item['green_points_earned'] = 0;
                    }

                    unset($item);

                    return $summary;
                }
            );
        }

        // Compatibility with existing repository tests.
        $items = $this->cart->items();

        if ($items === []) {
            throw new InvalidArgumentException('cart_empty');
        }

        $orderId = $this->orders->save(
            $userId,
            $address,
            $items,
            $this->cart->total()
        );

        $this->cart->clear();

        return $orderId;
    }
}
