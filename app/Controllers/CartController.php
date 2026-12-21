<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Response;
use App\Services\CartService;
use App\Core\View;

final class CartController
{
    public function index(): void
{
    $items = (new CartService())->items();

    $subtotalCents = 0;
    $itemCount = 0;

    foreach ($items as $item) {
        $subtotalCents += (int) round((float) $item['line_total_rm'] * 100);
        $itemCount += (int) $item['quantity'];
    }

    $_SESSION['cart_count'] = $itemCount;

    View::render('cart/index', [
        'title' => 'Your Bag | KrafBorneo',
        'items' => $items,
        'itemCount' => $itemCount,
        'subtotal' => number_format($subtotalCents / 100, 2, '.', ''),
    ]);
}
    
    public function update(): void
    {
        // Fetch requests must include the CSRF token for the current session.
        if (!Csrf::verifyRequest()) {
            Response::json([
                'ok' => false,
                'message' => 'Your session token is missing or expired. Refresh the page and try again.',
            ], 403);
        }

        $input = json_decode(file_get_contents('php://input'), true);

        if (!is_array($input)) {
            Response::json([
                'ok' => false,
                'message' => 'The request data is not valid JSON.',
            ], 400);
        }

        $action = $input['action'] ?? '';
        $service = new CartService();

        try {
            if ($action === 'add') {
                $productId = $this->integerValue($input, 'product_id');
                $quantity = $this->integerValue($input, 'quantity', 1);

                if ($productId === null || $quantity === null) {
                    Response::json(['ok' => false, 'message' => 'Invalid product or quantity.'], 400);
                }

                $items = $service->add($productId, $quantity);
            } elseif ($action === 'quantity') {
                $itemId = $this->integerValue($input, 'cart_item_id');
                $quantity = $this->integerValue($input, 'quantity');

                if ($itemId === null || $quantity === null) {
                    Response::json(['ok' => false, 'message' => 'Invalid cart item or quantity.'], 400);
                }

                $items = $service->updateQuantity($itemId, $quantity);
            } elseif ($action === 'remove') {
                $itemId = $this->integerValue($input, 'cart_item_id');

                if ($itemId === null) {
                    Response::json(['ok' => false, 'message' => 'Invalid cart item.'], 400);
                }

                $items = $service->remove($itemId);
            } else {
                Response::json(['ok' => false, 'message' => 'Unknown cart action.'], 400);
            }

            $subtotalCents = 0;
            $itemCount = 0;

            foreach ($items as $item) {
                $subtotalCents += (int) round((float) $item['line_total_rm'] * 100);
                $itemCount += (int) $item['quantity'];
            }

            $_SESSION['cart_count'] = $itemCount;

            Response::json([
                'ok' => true,
                'items' => $items,
                'item_count' => $itemCount,
                'subtotal_rm' => number_format($subtotalCents / 100, 2, '.', ''),
            ]);
        } catch (\InvalidArgumentException | \DomainException $e) {
            Response::json(['ok' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            error_log($e->getMessage());
            Response::json(['ok' => false, 'message' => 'Could not update the cart. Please try again.'], 500);
        }
    }

    private function integerValue(array $input, string $key, ?int $default = null): ?int
    {
        if (!array_key_exists($key, $input)) {
            return $default;
        }

        if (is_int($input[$key])) {
            return $input[$key];
        }

        if (is_string($input[$key]) && preg_match('/^-?\d+$/', $input[$key])) {
            return (int) $input[$key];
        }

        return null;
    }
}