<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Services\RuleValidator;
use PDO;
use Throwable;

final class CheckoutController
{
    /**
     * GET /checkout — Show checkout summary prefilled with the logged-in user's address.
     */
    public function index(): void
    {
        $user = AuthMiddleware::requireLogin();
        $pdo  = Database::pdo();

        $items = $this->fetchCartItems($pdo, (int) $user['user_id']);
        $subtotalRm = 0.0;
        foreach ($items as $item) {
            $subtotalRm += ((float) $item['unit_price']) * ((int) $item['quantity']);
        }

        $shipping = null;
        if (!empty($user['postcode']) && preg_match('/^\d{5}$/', (string) $user['postcode'])) {
            $shipping = RuleValidator::calculateShipping((string) $user['postcode'], $subtotalRm);
        }

        $flashMessages = Session::pullFlash();
        $errors = [];
        foreach ($flashMessages as $flash) {
            if (($flash['type'] ?? '') === 'checkout_error' && !empty($flash['message'])) {
                $errors[] = (string) $flash['message'];
            }
        }

        View::render('checkout/index', [
            'title'      => 'Checkout | KrafBorneo',
            'user'       => $user,
            'items'      => $items,
            'subtotalRm' => $subtotalRm,
            'shipping'   => $shipping,
            'errors'     => $errors,
            'old'        => $_SESSION['checkout_old'] ?? [],
        ]);
        unset($_SESSION['checkout_old']);
    }

    /**
     * POST /checkout — Atomic checkout with row locking (SELECT ... FOR UPDATE).
     */
    public function store(): void
    {
        $user   = AuthMiddleware::requireLogin();
        $userId = (int) $user['user_id'];

        $input = [
            'delivery_address' => Request::str('delivery_address'),
            'postcode'         => Request::str('postcode'),
            'city'             => Request::str('city'),
            'state'            => Request::str('state'),
            'payment_method'   => Request::str('payment_method') !== '' ? Request::str('payment_method') : 'FPX',
        ];

        $errors = RuleValidator::validateCheckoutInput($input);
        if (!empty($errors)) {
            $this->fail($errors, $input, 422);
        }

        $pdo = Database::pdo();

        try {
            $pdo->beginTransaction();

            // 1. Load user's cart items and lock the referenced product rows
            $cartItems = $this->fetchCartItemsForUpdate($pdo, $userId);

            $cartErrors = RuleValidator::validateCartItems($cartItems);
            if (!empty($cartErrors)) {
                $pdo->rollBack();
                $this->fail($cartErrors, $input, 409);
            }

            // 2. Calculate subtotal using locked DB prices (never trust client prices)
            $subtotalRm = 0.0;
            foreach ($cartItems as $item) {
                $subtotalRm += ((float) $item['unit_price']) * ((int) $item['quantity']);
            }

            // 3. Apply lecturer-announced rules hook
            $lecturerErrors = RuleValidator::validateLecturerRules($input, $cartItems, $subtotalRm);
            if (!empty($lecturerErrors)) {
                $pdo->rollBack();
                $this->fail($lecturerErrors, $input, 422);
            }

            // 4. Calculate shipping tier & grand total on the server
            $shipping   = RuleValidator::calculateShipping($input['postcode'], $subtotalRm);
            $shippingRm = (float) $shipping['shipping_rm'];
            $totalRm    = round($subtotalRm + $shippingRm, 2);

            // 5. Generate unique order number & insert order header
            $orderNumber = 'KB-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $orderStmt = $pdo->prepare(
                'INSERT INTO orders (
                    user_id, order_number, order_status, payment_method,
                    subtotal_rm, shipping_rm, total_rm,
                    delivery_address, postcode, city, state
                ) VALUES (
                    :user_id, :order_number, :order_status, :payment_method,
                    :subtotal_rm, :shipping_rm, :total_rm,
                    :delivery_address, :postcode, :city, :state
                )'
            );
            $orderStmt->execute([
                ':user_id'          => $userId,
                ':order_number'     => $orderNumber,
                ':order_status'     => 'Pending Payment',
                ':payment_method'   => $input['payment_method'],
                ':subtotal_rm'      => $subtotalRm,
                ':shipping_rm'      => $shippingRm,
                ':total_rm'         => $totalRm,
                ':delivery_address' => trim($input['delivery_address']),
                ':postcode'         => trim($input['postcode']),
                ':city'             => trim($input['city']),
                ':state'            => trim($input['state']),
            ]);

            $orderId = (int) $pdo->lastInsertId();

            // 6. Insert order_items snapshot and decrement product stock
            $itemStmt = $pdo->prepare(
                'INSERT INTO order_items (
                    order_id, product_id, quantity, unit_price_snapshot, line_total_rm
                ) VALUES (
                    :order_id, :product_id, :quantity, :unit_price_snapshot, :line_total_rm
                )'
            );
            $stockStmt = $pdo->prepare(
                'UPDATE products
                 SET stock_qty = stock_qty - :qty
                 WHERE product_id = :product_id AND stock_qty >= :qty_check'
            );

            foreach ($cartItems as $item) {
                $qty       = (int) $item['quantity'];
                $unitPrice = (float) $item['unit_price'];
                $lineTotal = round($unitPrice * $qty, 2);
                $productId = (int) $item['product_id'];

                $itemStmt->execute([
                    ':order_id'            => $orderId,
                    ':product_id'          => $productId,
                    ':quantity'            => $qty,
                    ':unit_price_snapshot' => $unitPrice,
                    ':line_total_rm'       => $lineTotal,
                ]);

                $stockStmt->execute([
                    ':qty'        => $qty,
                    ':product_id' => $productId,
                    ':qty_check'  => $qty,
                ]);

                if ($stockStmt->rowCount() !== 1) {
                    throw new \RuntimeException('Stock changed concurrently for product #' . $productId);
                }
            }

            // 7. Clear user's cart
            $clearStmt = $pdo->prepare(
                'DELETE ci FROM cart_items ci
                 INNER JOIN carts c ON c.cart_id = ci.cart_id
                 WHERE c.user_id = :user_id'
            );
            $clearStmt->execute([':user_id' => $userId]);

            $pdo->commit();

            if (Request::wantsJson()) {
                Response::json([
                    'ok'           => true,
                    'order_id'     => $orderId,
                    'order_number' => $orderNumber,
                    'total_rm'     => $totalRm,
                    'redirect_url' => '/member/receipt?order_id=' . $orderId,
                ], 201);
            }

            Session::flash('success', "Order {$orderNumber} placed successfully.");
            Response::redirect('/member/receipt?order_id=' . $orderId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[CheckoutController] ' . $e->getMessage());
            $this->fail(['Unable to complete checkout. Please try again.'], $input, 500);
        }
    }

    /**
     * Read-only cart fetch for rendering GET /checkout.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetchCartItems(PDO $pdo, int $userId): array
    {
        $stmt = $pdo->prepare(
            'SELECT ci.product_id, ci.quantity, p.product_name AS name, p.price_rm AS unit_price, p.stock_qty
             FROM carts c
             INNER JOIN cart_items ci ON ci.cart_id = c.cart_id
             INNER JOIN products p ON p.product_id = ci.product_id
             WHERE c.user_id = :user_id'
        );
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Locked cart + product fetch for atomic POST /checkout.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetchCartItemsForUpdate(PDO $pdo, int $userId): array
    {
        $stmt = $pdo->prepare(
            'SELECT ci.product_id, ci.quantity, p.product_name AS name, p.price_rm AS unit_price, p.stock_qty
             FROM carts c
             INNER JOIN cart_items ci ON ci.cart_id = c.cart_id
             INNER JOIN products p ON p.product_id = ci.product_id
             WHERE c.user_id = :user_id
             FOR UPDATE'
        );
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<int, string> $errors
     * @param array<string, string> $old
     */
    private function fail(array $errors, array $old, int $status): never
    {
        if (Request::wantsJson()) {
            Response::json(['ok' => false, 'errors' => $errors], $status);
        }
        foreach ($errors as $error) {
            Session::flash('checkout_error', $error);
        }
        $_SESSION['checkout_old'] = $old;
        Response::redirect('/checkout');
    }
}
