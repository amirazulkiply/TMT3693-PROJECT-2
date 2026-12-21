<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\CartService;
use DomainException;

final class CartController
{
    public function index(): void
    {
        $items = (new CartService())->items();
        $totals = $this->totals($items);
        View::render('cart/index', [
            'title' => 'Your Bag | KrafBorneo',
            'items' => $items,
            'itemCount' => $totals['item_count'],
            'subtotal' => $totals['subtotal_rm'],
        ]);
    }

    public function update(): void
    {
        // The front controller verifies CSRF for both normal forms and fetch requests.
        $input = $_POST ?: json_decode(file_get_contents('php://input'), true);
        $form = $_POST && !Request::wantsJson();
        if (!is_array($input)) {
            $this->fail('Invalid cart request.', 400, $form);
        }
        $action = $input['action'] ?? '';
        if (!in_array($action, ['add', 'quantity', 'remove'], true)) {
            $this->fail('Unknown cart action.', 400, $form);
        }
        $id = $this->positiveInt($input[$action === 'add' ? 'product_id' : 'cart_item_id'] ?? null);
        $quantity = $action === 'remove' ? 1 : $this->positiveInt(
            array_key_exists('quantity', $input) ? $input['quantity'] : ($action === 'add' ? 1 : null)
        );
        if (!$id || !$quantity) {
            $this->fail('Choose a valid item and quantity.', 400, $form);
        }

        try {
            $items = (new CartService())->change($action, $id, $quantity);
        } catch (DomainException $error) {
            $this->fail($error->getMessage(), 422, $form);
        }
        $totals = $this->totals($items);
        if ($form) {
            Response::redirect('/cart');
        }
        Response::json(['ok' => true, 'items' => $items] + $totals);
    }

    private function fail(string $message, int $status, bool $form): never
    {
        if ($form) {
            Session::flash('error', $message);
            Response::redirect('/cart');
        }
        Response::json(['ok' => false, 'message' => $message], $status);
    }

    private function positiveInt(mixed $input): ?int
    {
        if (!is_int($input) && !is_string($input)) {
            return null;
        }
        return filter_var($input, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
    }

    private function totals(array $items): array
    {
        $cents = 0;
        foreach ($items as $item) {
            $cents += (int) round((float) $item['line_total_rm'] * 100);
        }
        $_SESSION['cart_count'] = array_sum(array_column($items, 'quantity'));
        return [
            'item_count' => $_SESSION['cart_count'],
            'subtotal_rm' => number_format($cents / 100, 2, '.', ''),
        ];
    }
}
