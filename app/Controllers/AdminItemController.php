<?php
declare(strict_types=1);

namespace App\Controllers;

use PDO;
use Throwable;
use App\Core\Database;
use App\Core\Csrf;
use App\Services\Auth;
use App\Services\UploadService;

class AdminItemController {

    private function requireAdmin(): array {
        $user = Auth::user();
        if (!$user || ($user['role'] ?? '') !== 'admin') {
            http_response_code(403);
            die("Unauthorized access. Admin only.");
        }
        return $user;
    }

    public function index(): void {
        $this->requireAdmin();
        $pdo = Database::pdo();

        try {
            $categories = $pdo->query("SELECT * FROM categories ORDER BY category_name")->fetchAll(PDO::FETCH_ASSOC);
            $products = $pdo->query("
                SELECT p.*, c.category_name
                FROM products p
                JOIN categories c ON p.category_id = c.category_id
                ORDER BY p.product_id DESC
            ")->fetchAll(PDO::FETCH_ASSOC);

            $flashSuccess = $_SESSION['flash_success'] ?? null;
            $flashError = $_SESSION['flash_error'] ?? null;
            unset($_SESSION['flash_success'], $_SESSION['flash_error']);

            $title = "Manage Products - KrafBorneo Admin";
            ob_start();
            require __DIR__ . '/../Views/admin/products.php';
            $content = ob_get_clean();
            require __DIR__ . '/../Views/layout.php';

        } catch (Throwable $e) {
            error_log($e->getMessage());
            http_response_code(500);
            die("Unable to load products. Please try again later.");
        }
    }

    public function save(): void {
        $admin = $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            die("Method Not Allowed.");
        }

        // Check CSRF if Csrf class has a verify method
        if (method_exists(Csrf::class, 'verify') && !Csrf::verify($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            die("Invalid CSRF token.");
        }

        $pdo         = Database::pdo();
        $productId   = isset($_POST['product_id']) && $_POST['product_id'] !== '' ? (int)$_POST['product_id'] : null;
        $categoryId  = (int)($_POST['category_id'] ?? 0);
        $name        = trim($_POST['product_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price       = trim((string)($_POST['price_rm'] ?? ''));
        $stock       = trim((string)($_POST['stock_qty'] ?? ''));
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;
        $auditReason = trim($_POST['audit_reason'] ?? '');

        // Server-side 9-field validation
        $errors = [];
        if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
            $errors[] = 'Product name must be 3–100 characters.';
        }
        if (mb_strlen($description) < 20 || mb_strlen($description) > 1000) {
            $errors[] = 'Description must be 20–1000 characters.';
        }
        if (!preg_match('/^\d+(\.\d{1,2})?$/', $price) || (float)$price <= 0 || (float)$price > 99999.99) {
            $errors[] = 'Price must be between RM 0.01 and RM 99,999.99 (max. 2 decimal places).';
        }
        if (!ctype_digit($stock) || (int)$stock < 0 || (int)$stock > 9999) {
            $errors[] = 'Stock must be a whole number between 0 and 9,999.';
        }
        if ($categoryId <= 0) {
            $errors[] = 'Please select a valid category.';
        }

        // Check unique product name within the same category
        $dupSql = $productId
            ? "SELECT COUNT(*) FROM products WHERE category_id = ? AND product_name = ? AND product_id != ?"
            : "SELECT COUNT(*) FROM products WHERE category_id = ? AND product_name = ?";
        $dupStmt = $pdo->prepare($dupSql);
        $dupStmt->execute($productId ? [$categoryId, $name, $productId] : [$categoryId, $name]);
        if ($dupStmt->fetchColumn() > 0) {
            $errors[] = 'A product with this name already exists in the selected category.';
        }

        // Auto-availability if stock is 0 (Business Rule #1)
        if ((int)$stock === 0) {
            $isAvailable = 0;
        }

        // Upload image (if provided)
        $newImage = null;
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploader = new UploadService();
            $uploadResult = $uploader->uploadProductImage($_FILES['product_image']);
            if (!$uploadResult['ok']) {
                $errors[] = $uploadResult['error'];
            } else {
                $newImage = $uploadResult['filename'];
            }
        }

        // Check existing product on Edit & require Audit Reason if price/stock changed
        $oldProduct = null;
        if ($productId) {
            $oldStmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ?");
            $oldStmt->execute([$productId]);
            $oldProduct = $oldStmt->fetch(PDO::FETCH_ASSOC);
            if (!$oldProduct) {
                $errors[] = 'Product not found.';
            } else {
                $priceChanged = (float)$oldProduct['price_rm'] !== (float)$price;
                $stockChanged = (int)$oldProduct['stock_qty'] !== (int)$stock;
                if (($priceChanged || $stockChanged) && $auditReason === '') {
                    $errors[] = 'An audit reason is required when changing price or stock.';
                }
            }
        }

        if (!empty($errors)) {
            $_SESSION['flash_error'] = implode(' ', $errors);
            header('Location: /admin/products');
            exit;
        }

        // SQL Transaction (atomic Update/Insert + Audit Log)
        try {
            $pdo->beginTransaction();

            if ($productId) {
                $imageToSave = $newImage ?? $oldProduct['image_filename'];
                $upd = $pdo->prepare("
                    UPDATE products
                    SET category_id = ?, product_name = ?, description = ?, price_rm = ?, stock_qty = ?, image_filename = ?, is_available = ?
                    WHERE product_id = ?
                ");
                $upd->execute([$categoryId, $name, $description, (float)$price, (int)$stock, $imageToSave, $isAvailable, $productId]);

                if ((float)$oldProduct['price_rm'] !== (float)$price) {
                    $log = $pdo->prepare("
                        INSERT INTO audit_logs (admin_user_id, action_type, target_id, old_value, new_value, created_at)
                        VALUES (?, 'PRICE_CHANGE', ?, ?, ?, NOW())
                    ");
                    $log->execute([
                        $admin['user_id'],
                        $productId,
                        'RM ' . number_format((float)$oldProduct['price_rm'], 2),
                        'RM ' . number_format((float)$price, 2) . ' (' . $auditReason . ')'
                    ]);
                }

                if ((int)$oldProduct['stock_qty'] !== (int)$stock) {
                    $log = $pdo->prepare("
                        INSERT INTO audit_logs (admin_user_id, action_type, target_id, old_value, new_value, created_at)
                        VALUES (?, 'STOCK_CHANGE', ?, ?, ?, NOW())
                    ");
                    $log->execute([
                        $admin['user_id'],
                        $productId,
                        (string)$oldProduct['stock_qty'],
                        (string)$stock . ' (' . $auditReason . ')'
                    ]);
                }

                $_SESSION['flash_success'] = "Product '{$name}' was updated successfully and recorded in the Audit Log.";
            } else {
                $imageToSave = $newImage ?? 'default-craft.webp';
                $ins = $pdo->prepare("
                    INSERT INTO products (category_id, product_name, description, price_rm, stock_qty, image_filename, is_available)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $ins->execute([$categoryId, $name, $description, (float)$price, (int)$stock, $imageToSave, $isAvailable]);
                $newId = (int)$pdo->lastInsertId();

                $log = $pdo->prepare("
                    INSERT INTO audit_logs (admin_user_id, action_type, target_id, old_value, new_value, created_at)
                    VALUES (?, 'PRODUCT_CREATE', ?, '-', ?, NOW())
                ");
                $log->execute([
                    $admin['user_id'],
                    $newId,
                    "Name: {$name} | RM " . number_format((float)$price, 2) . " | Stock: {$stock}"
                ]);

                $_SESSION['flash_success'] = "New product '{$name}' was added successfully.";
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log($e->getMessage());
            $_SESSION['flash_error'] = 'Database error: transaction rolled back.';
        }

        header('Location: /admin/products');
        exit;
    }
}
