<?php
declare(strict_types=1);

namespace App\Models;

use DomainException;
use PDO;
use Throwable;

final class Product
{
    public function __construct(private PDO $db)
    {
    }

    public function listing(): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, c.category_name FROM products p
             JOIN categories c ON c.category_id = p.category_id ORDER BY p.product_id DESC'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function categories(): array
    {
        $stmt = $this->db->prepare('SELECT category_id, category_name FROM categories ORDER BY category_name');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** The change and its audit records must either all succeed or all roll back. */
    public function save(?int $id, array $values, int $adminId): void
    {
        $this->db->beginTransaction();
        try {
            if ($id === null) {
                $stmt = $this->db->prepare(
                    'INSERT INTO products (category_id, product_name, description, price_rm, stock_qty, image_filename, is_available)
                     VALUES (:category, :name, :description, :price, :stock, :image, :available)'
                );
                $stmt->execute($values);
                $id = (int) $this->db->lastInsertId();
                $this->audit($adminId, $id, 'CREATE_PRODUCT', null, $values['name']);
            } else {
                $stmt = $this->db->prepare('SELECT * FROM products WHERE product_id = ? FOR UPDATE');
                $stmt->execute([$id]);
                $previous = $stmt->fetch();
                if (!$previous) {
                    throw new DomainException('Product no longer exists.');
                }
                // Keep the existing image unless a new one was uploaded.
                $stmt = $this->db->prepare(
                    'UPDATE products SET category_id = :category, product_name = :name, description = :description,
                     price_rm = :price, stock_qty = :stock, image_filename = COALESCE(:image, image_filename),
                     is_available = :available WHERE product_id = :id'
                );
                $stmt->execute($values + ['id' => $id]);
                if ((float) $previous['price_rm'] !== (float) $values['price']) {
                    $this->audit($adminId, $id, 'PRICE_CHANGE', $previous['price_rm'], $values['price']);
                }
                if ((int) $previous['stock_qty'] !== $values['stock']) {
                    $this->audit($adminId, $id, 'STOCK_CHANGE', (string) $previous['stock_qty'], (string) $values['stock']);
                }
                if ($previous['product_name'] !== $values['name'] || $previous['description'] !== $values['description']
                    || (int) $previous['category_id'] !== $values['category'] || $values['image'] !== null) {
                    $this->audit($adminId, $id, 'UPDATE_PRODUCT', $previous['product_name'], $values['name']);
                }
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    private function audit(int $adminId, int $id, string $type, ?string $old, string $new): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO audit_logs (admin_user_id, action_type, target_id, old_value, new_value, reason)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$adminId, $type, $id, $old, $new, 'Product management']);
    }
}
