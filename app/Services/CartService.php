<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Session;
use App\Models\Cart;
use DomainException;
use PDO;
use Throwable;

final class CartService
{
    private PDO $db;
    private Cart $cart;

    public function __construct()
    {
        $this->db = Database::pdo();
        $this->cart = new Cart($this->db);
    }

    public function items(): array
    {
        $user = Auth::user();
        $id = $this->cart->find($user ? (int) $user['user_id'] : null, $_SESSION['cart_token'] ?? null);
        $items = $this->cart->items($id);
        foreach ($items as &$item) {
            $item['quantity_limit'] = min((int) $item['stock_qty'], RuleValidator::MAX_QTY_PER_SKU);
        }
        return $items;
    }

    /** Merge only this session's anonymous bag. Keep the member's existing quantities first. */
    public function onLogin(int $userId): void
    {
        $guestId = $this->cart->find(null, $_SESSION['cart_token'] ?? null);
        $adjusted = false;
        $this->db->beginTransaction();
        try {
            $this->cart->lockMember($userId);
            $memberId = $this->cart->find($userId);
            $saved = array_column($this->cart->items($memberId), 'quantity', 'product_id');
            foreach ($this->cart->items($guestId) as $item) {
                $productId = (int) $item['product_id'];
                $existing = (int) ($saved[$productId] ?? 0);
                $limit = $item['is_available'] ? min((int) $item['stock_qty'], RuleValidator::MAX_QTY_PER_SKU) : 0;
                $requested = $existing + (int) $item['quantity'];
                $adjusted = $adjusted || $requested > $limit;
                $quantity = min($requested, $limit);
                if ($quantity > $existing) {
                    $memberId ??= $this->cart->create($userId, null);
                    $this->cart->setQuantity($memberId, $productId, $quantity);
                    $saved[$productId] = $quantity;
                }
            }
            if ($guestId !== null) {
                $this->cart->discardGuest($guestId);
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
        unset($_SESSION['cart_token']);
        $_SESSION['cart_count'] = array_sum($saved);
        if ($adjusted) {
            Session::flash('info', 'Some items could not be added within stock or order limits. Please review your bag.');
            Auth::rememberIntended('/cart');
        }
    }

    public function change(string $action, int $id, int $quantity): array
    {
        $user = Auth::user();
        $userId = $user ? (int) $user['user_id'] : null;
        $this->db->beginTransaction();
        try {
            if ($userId !== null) {
                $this->cart->lockMember((int) $userId);
            } else {
                // PHP's session lock serializes requests for the same guest.
                $_SESSION['cart_token'] ??= bin2hex(random_bytes(32));
            }
            $token = $userId === null ? $_SESSION['cart_token'] : null;
            $cartId = $this->cart->find($userId, $token);
            $items = $this->cart->items($cartId);

            if ($action === 'add') {
                $productId = $id;
                $quantity += (int) (array_column($items, 'quantity', 'product_id')[$productId] ?? 0);
            } else {
                // Item IDs from another bag must never be editable or removable here.
                $item = array_column($items, null, 'cart_item_id')[$id] ?? null;
                if (!$item) {
                    throw new DomainException('Cart item was not found.');
                }
                $productId = (int) $item['product_id'];
            }

            if ($action === 'remove') {
                $this->cart->remove($cartId, $id);
            } else {
                $stock = $this->cart->stock($productId);
                if ($stock === null) {
                    throw new DomainException('This product is not available.');
                }
                if ($quantity > $stock) {
                    throw new DomainException('Requested quantity exceeds available stock.');
                }
                if ($quantity > RuleValidator::MAX_QTY_PER_SKU) {
                    throw new DomainException('Maximum quantity per product is ' . RuleValidator::MAX_QTY_PER_SKU . '.');
                }
                $cartId ??= $this->cart->create($userId, $token);
                $this->cart->setQuantity($cartId, $productId, $quantity);
            }
            $updated = $this->items();
            $this->db->commit();
            return $updated;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
