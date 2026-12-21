<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Services\Auth;
use App\Services\UploadService;
use PDO;
use Throwable;

class AdminItemController
{
    private PDO $db;
    private UploadService $uploadService;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->uploadService = new UploadService();
    }

    /**
     * Display the Admin Product Management page.
     */
    public function index(): void
    {
        $stmt = $this->db->query(
            'SELECT p.*, c.name AS category_name
             FROM products p
             LEFT JOIN categories c ON p.category_id = c.id
             ORDER BY p.created_at DESC'
        );
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $catStmt = $this->db->query('SELECT id, name FROM categories ORDER BY name ASC');
        $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

        $flashSuccess = $_SESSION['flash_success'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        require dirname(__DIR__) . '/Views/admin/products.php';
    }

    /**
     * Handle create or update product requests.
     */
    public function save(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /admin/products');
            exit;
        }

        $id          = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price       = (float) ($_POST['price'] ?? 0);
        $stock       = (int) ($_POST['stock'] ?? 0);
        $categoryId  = isset($_POST['category_id']) && $_POST['category_id'] !== '' ? (int) $_POST['category_id'] : null;

        if ($name === '' || $price <= 0 || $stock < 0) {
            $_SESSION['flash_error'] = 'Please provide a valid product name, positive price, and non-negative stock quantity.';
            header('Location: /admin/products');
            exit;
        }

        try {
            $imagePath = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $imagePath = $this->uploadService->uploadProductImage($_FILES['image']);
            }

            if ($id === null) {
                $stmt = $this->db->prepare(
                    'INSERT INTO products (category_id, name, description, price, stock, image_path, created_at)
                     VALUES (:category_id, :name, :description, :price, :stock, :image_path, NOW())'
                );
                $stmt->execute([
                    ':category_id' => $categoryId,
                    ':name'        => $name,
                    ':description' => $description,
                    ':price'       => $price,
                    ':stock'       => $stock,
                    ':image_path'  => $imagePath,
                ]);
                $newId = (int) $this->db->lastInsertId();
                $this->logAudit('CREATE_PRODUCT', "Created product #$newId ($name)");
                $_SESSION['flash_success'] = 'Product added successfully.';
            } else {
                if ($imagePath !== null) {
                    $stmt = $this->db->prepare(
                        'UPDATE products
                         SET category_id = :category_id, name = :name, description = :description,
                             price = :price, stock = :stock, image_path = :image_path
                         WHERE id = :id'
                    );
                    $stmt->execute([
                        ':category_id' => $categoryId,
                        ':name'        => $name,
                        ':description' => $description,
                        ':price'       => $price,
                        ':stock'       => $stock,
                        ':image_path'  => $imagePath,
                        ':id'          => $id,
                    ]);
                } else {
                    $stmt = $this->db->prepare(
                        'UPDATE products
                         SET category_id = :category_id, name = :name, description = :description,
                             price = :price, stock = :stock
                         WHERE id = :id'
                    );
                    $stmt->execute([
                        ':category_id' => $categoryId,
                        ':name'        => $name,
                        ':description' => $description,
                        ':price'       => $price,
                        ':stock'       => $stock,
                        ':id'          => $id,
                    ]);
                }
                $this->logAudit('UPDATE_PRODUCT', "Updated product #$id ($name)");
                $_SESSION['flash_success'] = 'Product updated successfully.';
            }
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = 'Failed to save product: ' . $e->getMessage();
        }

        header('Location: /admin/products');
        exit;
    }

    /**
     * Record an admin action in the audit_logs table.
     */
    private function logAudit(string $action, string $details): void
    {
        try {
            $userId = Auth::id() ?? null;
            $stmt = $this->db->prepare(
                'INSERT INTO audit_logs (user_id, action, details, created_at)
                 VALUES (:user_id, :action, :details, NOW())'
            );
            $stmt->execute([
                ':user_id' => $userId,
                ':action'  => $action,
                ':details' => $details,
            ]);
        } catch (Throwable $ignored) {
            // Do not block the main operation if audit logging fails
        }
    }
}
