<?php
declare(strict_types=1);

// Keep internal PHP/database errors out of API responses.
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function cartResponse(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// Cart mutations must use POST.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    cartResponse(405, [
        'ok' => false,
        'error' => 'method_not_allowed',
        'message' => 'This request method is not allowed.'
    ]);
}

try {
    // Reuse the application's session configuration and CSRF token.
    // A guest may still add products to their session cart.
    require_once __DIR__ . '/auth.php';

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token)
        || $token === ''
        || !hash_equals(csrfToken(), $token)
    ) {
        cartResponse(403, [
            'ok' => false,
            'error' => 'invalid_csrf_token',
            'message' => 'Invalid request. Refresh the page and try again.'
        ]);
    }

    // Reject malformed IDs and quantities before using the cart service.
    $rawProductId = $_POST['product_id'] ?? null;
    $rawQuantity = $_POST['qty'] ?? '1';

    $productId = is_string($rawProductId)
        ? filter_var($rawProductId, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 2147483647]
        ])
        : false;

    if ($productId === false) {
        cartResponse(400, [
            'ok' => false,
            'error' => 'invalid_product_id',
            'message' => 'Please select a valid product.'
        ]);
    }

    $quantity = is_string($rawQuantity)
        ? filter_var($rawQuantity, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 99]
        ])
        : false;

    if ($quantity === false) {
        cartResponse(400, [
            'ok' => false,
            'error' => 'invalid_quantity',
            'message' => 'Quantity must be a whole number between 1 and 99.'
        ]);
    }

    $count = flashfood_application($conn)->cart()->add($productId, $quantity);

    cartResponse(200, ['ok' => true, 'count' => $count]);

} catch (InvalidArgumentException $error) {
    cartResponse(400, [
        'ok' => false,
        'error' => 'invalid_request',
        'message' => 'Please check the product and quantity.'
    ]);

} catch (OutOfBoundsException $error) {
    cartResponse(404, [
        'ok' => false,
        'error' => 'not_found',
        'message' => 'The product is no longer available.'
    ]);

} catch (Throwable $error) {
    error_log('basket.request_failed: ' . get_class($error));

    cartResponse(500, [
        'ok' => false,
        'error' => 'server_error',
        'message' => 'Could not add the product. Please try again.'
    ]);
}
