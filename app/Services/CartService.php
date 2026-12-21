<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

final class CartService
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::pdo();
    }
    private function guestToken(): string
{
    $token = $_SESSION['cart_token'] ?? '';

    if (!is_string($token) || $token === '') {
        $token = bin2hex(random_bytes(32));
        $_SESSION['cart_token'] = $token;
    }

    return $token;
}
public function currentCartId(): int
{
    $user = Auth::user();

    if ($user !== null) {
        $stmt = $this->pdo->prepare(
            'SELECT cart_id FROM carts WHERE user_id = :user_id LIMIT 1'
        );
        $stmt->execute(['user_id' => (int) $user['user_id']]);
    } else {
        $token = $this->guestToken();

        $stmt = $this->pdo->prepare(
            'SELECT cart_id FROM carts WHERE session_token = :token LIMIT 1'
        );
        $stmt->execute(['token' => $token]);
    }

    $cartId = $stmt->fetchColumn();

    if ($cartId !== false) {
        return (int) $cartId;
    }

    if ($user !== null) {
        $stmt = $this->pdo->prepare(
            'INSERT INTO carts (user_id, session_token) VALUES (:user_id, NULL)'
        );
        $stmt->execute(['user_id' => (int) $user['user_id']]);
    } else {
        $stmt = $this->pdo->prepare(
            'INSERT INTO carts (user_id, session_token) VALUES (NULL, :token)'
        );
        $stmt->execute(['token' => $token]);
    }

    return (int) $this->pdo->lastInsertId();
}
public function items(): array
{
    $sql = "
        SELECT
            ci.cart_item_id,
            ci.product_id,
            ci.quantity,
            p.product_name,
            p.price_rm,
            p.stock_qty,
            p.image_filename,
            p.is_available,
            (p.price_rm * ci.quantity) AS line_total_rm
        FROM cart_items ci
        INNER JOIN products p ON p.product_id = ci.product_id
        WHERE ci.cart_id = :cart_id
        ORDER BY ci.added_at ASC
    ";

    $stmt = $this->pdo->prepare($sql);
    $stmt->execute(['cart_id' => $this->currentCartId()]);

    return $stmt->fetchAll();
}
public function add(int $productId, int $quantity = 1): array
{
    if ($productId < 1 || $quantity < 1) {
        throw new \InvalidArgumentException('Choose a valid product and quantity.');
    }

    $stmt = $this->pdo->prepare(
        'SELECT stock_qty, is_available
         FROM products
         WHERE product_id = :product_id
         LIMIT 1'
    );
    $stmt->execute(['product_id' => $productId]);
    $product = $stmt->fetch();

    if (!$product || !(bool) $product['is_available']) {
        throw new \DomainException('This product is not available.');
    }

    $cartId = $this->currentCartId();
    $stock = (int) $product['stock_qty'];

    $stmt = $this->pdo->prepare(
        'SELECT cart_item_id, quantity
         FROM cart_items
         WHERE cart_id = :cart_id AND product_id = :product_id
         LIMIT 1'
    );
    $stmt->execute([
        'cart_id' => $cartId,
        'product_id' => $productId,
    ]);
    $existing = $stmt->fetch();

    $newQuantity = ($existing ? (int) $existing['quantity'] : 0) + $quantity;

    if ($newQuantity > $stock) {
        throw new \DomainException('Requested quantity exceeds available stock.');
    }

    if ($existing) {
        $stmt = $this->pdo->prepare(
            'UPDATE cart_items
             SET quantity = :quantity
             WHERE cart_item_id = :cart_item_id AND cart_id = :cart_id'
        );
        $stmt->execute([
            'quantity' => $newQuantity,
            'cart_item_id' => (int) $existing['cart_item_id'],
            'cart_id' => $cartId,
        ]);
    } else {
        $stmt = $this->pdo->prepare(
            'INSERT INTO cart_items (cart_id, product_id, quantity)
             VALUES (:cart_id, :product_id, :quantity)'
        );
        $stmt->execute([
            'cart_id' => $cartId,
            'product_id' => $productId,
            'quantity' => $newQuantity,
        ]);
    }

    return $this->items();
}
public function updateQuantity(int $cartItemId, int $quantity): array
{
    if ($cartItemId < 1 || $quantity < 1) {
        throw new \InvalidArgumentException('Choose a valid cart item and quantity.');
    }

    $cartId = $this->currentCartId();

    $stmt = $this->pdo->prepare(
        'SELECT ci.cart_item_id, p.stock_qty, p.is_available
         FROM cart_items ci
         INNER JOIN products p ON p.product_id = ci.product_id
         WHERE ci.cart_item_id = :item_id
           AND ci.cart_id = :cart_id
         LIMIT 1'
    );
    $stmt->execute([
        'item_id' => $cartItemId,
        'cart_id' => $cartId,
    ]);
    $item = $stmt->fetch();

    if (!$item) {
        throw new \DomainException('Cart item was not found.');
    }

    if (!(bool) $item['is_available']) {
        throw new \DomainException('This product is not available.');
    }

    if ($quantity > (int) $item['stock_qty']) {
        throw new \DomainException('Requested quantity exceeds available stock.');
    }

    $stmt = $this->pdo->prepare(
        'UPDATE cart_items
         SET quantity = :quantity
         WHERE cart_item_id = :item_id AND cart_id = :cart_id'
    );
    $stmt->execute([
        'quantity' => $quantity,
        'item_id' => $cartItemId,
        'cart_id' => $cartId,
    ]);

    return $this->items();
}
public function remove(int $cartItemId): array
{
    if ($cartItemId < 1) {
        throw new \InvalidArgumentException('Choose a valid cart item.');
    }

    $stmt = $this->pdo->prepare(
        'DELETE FROM cart_items
         WHERE cart_item_id = :item_id
           AND cart_id = :cart_id'
    );
    $stmt->execute([
        'item_id' => $cartItemId,
        'cart_id' => $this->currentCartId(),
    ]);

    if ($stmt->rowCount() === 0) {
        throw new \DomainException('Cart item was not found.');
    }

    return $this->items();
}
}

