<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Services\RuleValidator;
use PDO;
use RuntimeException;
use Throwable;

final class CheckoutController
{
    private const ALLOWED_PAYMENT_METHODS = ['FPX', 'S Pay Global', 'Dummy Card'];

    /**
     * GET /checkout — Show checkout summary prefilled with the logged-in user's address.
     */
    public function index(): void
    {
        $user = AuthMiddleware::requireLogin();
        $pdo  = Database::pdo();

        // Ensure CSRF token is initialized for the session
        Csrf::token();

        $items = $this->fetchCartItems($pdo, (int) $user['user_id']);

        $subtotalCents = 0;
        foreach ($items as $item) {
            $qty           = (int) $item['quantity'];
            $unitCents     = (int) round(((float) $item['unit_price']) * 100);
            $subtotalCents += $unitCents * $qty;
        }
        $subtotalRm = $subtotalCents / 100;

        $old = $_SESSION['checkout_old'] ?? [];
        unset($_SESSION['checkout_old']);
        $old = is_array($old) ? $old : [];

        $effectivePostcode = trim((string) ($old['postcode'] ?? ($user['postcode'] ?? '')));
        $shipping = null;
        if ($effectivePostcode !== '' && preg_match('/^\d{5}$/', $effectivePostcode)) {
            $shipping = RuleValidator::calculateShipping($effectivePostcode, $subtotalRm);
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
            'old'        => $old,
        ]);
    }

    /**
     * POST /checkout — Atomic checkout with direct product row locking (SELECT ... FOR UPDATE).
     */
    public function store(): void
    {
        $user   = AuthMiddleware::requireLogin();
        $userId = (int) $user['user_id'];

        $rawPayment = trim(Request::str('payment_method'));
        $paymentMethod = in_array($rawPayment, self::ALLOWED_PAYMENT_METHODS, true)
            ? $rawPayment
            : ($rawPayment !== '' ? $rawPayment : 'FPX');

        $input = [
            'delivery_address' => trim(Request::str('delivery_address')),
            'postcode'         => trim(Request::str('postcode')),
            'city'             => trim(Request::str('city')),
            'state'            => trim(Request::str('state')),
            'payment_method'   => $paymentMethod,
        ];

        // CSRF is already verified globally in public/index.php via Csrf::verifyRequest()
        $errors = RuleValidator::validateCheckoutInput($input);
        if (!empty($errors)) {
            $this->fail($errors, $input, 422);
        }

        $pdo = Database::pdo();

        try {
            $pdo->beginTransaction();

            // 1. Load cart items (reference quantities & names)
            $cartItems = $this->fetchCartItems($pdo, $userId);

            $cartErrors = RuleValidator::validateCartItems($cartItems);
            if (!empty($cartErrors)) {
                $pdo->rollBack();
                $this->fail($cartErrors, $input, 409);
            }

            // 1b. Lock referenced product rows directly in deterministic order
            $productIds = array_values(array_unique(array_map(
                static fn(array $row): int => (int) $row['product_id'],
                $cartItems
            )));
            sort($productIds, SORT_NUMERIC);

            $placeholders = implode(',', array_fill(0, count($productIds), '?'));
            $lockStmt = $pdo->prepare(
                "SELECT product_id, stock_qty, price_rm, is_available
                 FROM products
                 WHERE product_id IN ({$placeholders})
                 ORDER BY product_id ASC
                 FOR UPDATE"
            );
            $lockStmt->execute($productIds);

            $lockedProducts = [];
            foreach ($lockStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $lockedProducts[(int) $row['product_id']] = $row;
            }

            // Re-validate availability, stock, and subtotal using locked DB prices
            $subtotalCents = 0;
            foreach ($cartItems as &$item) {
                $pid = (int) $item['product_id'];
                $qty = (int) $item['quantity'];
                $p   = $lockedProducts[$pid] ?? null;

                if ($p === null || (int) $p['is_available'] !== 1) {
                    $pdo->rollBack();
                    $this->fail(["{$item['name']} is no longer available."], $input, 409);
                }

                if ((int) $p['stock_qty'] < $qty) {
                    $pdo->rollBack();
                    $this->fail(["Insufficient stock for {$item['name']}."], $input, 409);
                }

                $item['unit_price'] = (float) $p['price_rm'];
                $unitCents          = (int) round(((float) $p['price_rm']) * 100);
                $subtotalCents      += $unitCents * $qty;
            }
            unset($item);

            $subtotalRm = $subtotalCents / 100;

            // 2. Apply lecturer-announced rules hook
            $lecturerErrors = RuleValidator::validateLecturerRules($input, $cartItems, $subtotalRm);
            if (!empty($lecturerErrors)) {
                $pdo->rollBack();
                $this->fail($lecturerErrors, $input, 422);
            }

            // 3. Calculate shipping tier & grand total on the server
            $shipping      = RuleValidator::calculateShipping($input['postcode'], $subtotalRm);
            $shippingCents = (int) round(((float) $shipping['shipping_rm']) * 100);
            $shippingRm    = $shippingCents / 100;
            $totalRm       = ($subtotalCents + $shippingCents) / 100;

            // 4. Generate unique order number & insert order header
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
                ':delivery_address' => $input['delivery_address'],
                ':postcode'         => $input['postcode'],
                ':city'             => $input['city'],
                ':state'            => $input['state'],
            ]);

            $orderId = (int) $pdo->lastInsertId();

            // 5. Insert order_items snapshot, decrement stock, and auto-hide zero-stock products
            $itemStmt = $pdo->prepare(
                'INSERT INTO order_items (
                    order_id, product_id, quantity, unit_price_snapshot, line_total_rm
                ) VALUES (
                    :order_id, :product_id, :quantity, :unit_price_snapshot, :line_total_rm
                )'
            );

            // Use positional placeholders to avoid duplicate named-parameter quirks across PDO drivers
            $stockStmt = $pdo->prepare(
                'UPDATE products
                 SET stock_qty = stock_qty - ?,
                     is_available = CASE WHEN (stock_qty - ?) <= 0 THEN 0 ELSE is_available END
                 WHERE product_id = ? AND stock_qty >= ?'
            );

            foreach ($cartItems as $item) {
                $qty            = (int) $item['quantity'];
                $unitCents      = (int) round(((float) $item['unit_price']) * 100);
                $unitPrice      = $unitCents / 100;
                $lineTotalCents = $unitCents * $qty;
                $lineTotal      = $lineTotalCents / 100;
                $productId      = (int) $item['product_id'];

                $itemStmt->execute([
                    ':order_id'            => $orderId,
                    ':product_id'          => $productId,
                    ':quantity'            => $qty,
                    ':unit_price_snapshot' => $unitPrice,
                    ':line_total_rm'       => $lineTotal,
                ]);

                $stockStmt->execute([$qty, $qty, $productId, $qty]);

                if ($stockStmt->rowCount() === 0) {
                    $lockedStock = $lockedProducts[$productId]['stock_qty'] ?? 'unknown';
                    throw new RuntimeException(
                        "Stock update affected 0 rows for product #{$productId} (qty={$qty}, locked_stock={$lockedStock})"
                    );
                }
            }

            // 6. Clear user's cart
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
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[CheckoutController][Conflict] ' . $e->getMessage());
            $this->fail(['Stock changed concurrently. Please review your bag and try again.'], $input, 409);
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
             WHERE c.user_id = :user_id
             ORDER BY p.product_id ASC'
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
