<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class Cart
{
    public function __construct(private PDO $db)
    {
    }

    // A user row exists even before the first cart. Serialize writes from different devices.
    public function lockMember(int $userId): void
    {
        $stmt = $this->db->prepare('SELECT user_id FROM users WHERE user_id = ? FOR UPDATE');
        $stmt->execute([$userId]);
    }

    public function find(?int $userId, ?string $token = null): ?int
    {
        if ($userId !== null) {
            $stmt = $this->db->prepare('SELECT cart_id FROM carts WHERE user_id = ? ORDER BY cart_id LIMIT 1');
            $stmt->execute([$userId]);
        } elseif ($token) {
            $stmt = $this->db->prepare('SELECT cart_id FROM carts WHERE user_id IS NULL AND session_token = ? LIMIT 1');
            $stmt->execute([$token]);
        } else {
            return null;
        }
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function create(?int $userId, ?string $token): int
    {
        $stmt = $this->db->prepare('INSERT INTO carts (user_id, session_token) VALUES (?, ?)');
        $stmt->execute([$userId, $token]);
        return (int) $this->db->lastInsertId();
    }

    public function items(?int $cartId): array
    {
        if ($cartId === null) {
            return [];
        }
        $stmt = $this->db->prepare(
            'SELECT ci.cart_item_id, ci.product_id, ci.quantity, p.product_name, p.price_rm,
                    p.stock_qty, p.image_filename, (p.is_available AND c.is_active) AS is_available,
                    (p.price_rm * ci.quantity) AS line_total_rm
             FROM cart_items ci
             JOIN products p ON p.product_id = ci.product_id
             JOIN categories c ON c.category_id = p.category_id
             WHERE ci.cart_id = ? ORDER BY ci.added_at, ci.cart_item_id'
        );
        $stmt->execute([$cartId]);
        return $stmt->fetchAll();
    }

    public function stock(int $productId): ?int
    {
        $stmt = $this->db->prepare(
            'SELECT p.stock_qty FROM products p JOIN categories c ON c.category_id = p.category_id
             WHERE p.product_id = ? AND p.is_available = 1 AND c.is_active = 1'
        );
        $stmt->execute([$productId]);
        $stock = $stmt->fetchColumn();
        return $stock === false ? null : (int) $stock;
    }

    public function setQuantity(int $cartId, int $productId, int $quantity): void
    {
        $stmt = $this->db->prepare('SELECT cart_item_id FROM cart_items WHERE cart_id = ? AND product_id = ?');
        $stmt->execute([$cartId, $productId]);
        $itemId = $stmt->fetchColumn();
        if ($itemId === false) {
            $stmt = $this->db->prepare('INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)');
            $stmt->execute([$cartId, $productId, $quantity]);
        } else {
            $stmt = $this->db->prepare('UPDATE cart_items SET quantity = ? WHERE cart_id = ? AND cart_item_id = ?');
            $stmt->execute([$quantity, $cartId, $itemId]);
        }
    }

    public function remove(int $cartId, int $itemId): void
    {
        $stmt = $this->db->prepare('DELETE FROM cart_items WHERE cart_id = ? AND cart_item_id = ?');
        $stmt->execute([$cartId, $itemId]);
    }

    public function clear(int $cartId): void
    {
        $stmt = $this->db->prepare('DELETE FROM cart_items WHERE cart_id = ?');
        $stmt->execute([$cartId]);
    }

    public function discardGuest(int $cartId): void
    {
        // The foreign key removes the guest lines after they have been copied.
        $stmt = $this->db->prepare('DELETE FROM carts WHERE cart_id = ? AND user_id IS NULL');
        $stmt->execute([$cartId]);
    }
}
