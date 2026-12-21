<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Models\Product;
use App\Services\UploadService;
use DomainException;
use PDOException;
use Throwable;

final class AdminItemController
{
    public function index(): void
    {
        AuthMiddleware::requireRole('admin');
        $model = new Product(Database::pdo());
        $products = $model->listing();
        $categories = $model->categories();
        $flashSuccess = $_SESSION['flash_success'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);
        $title = "Manage Products - KrafBorneo Admin";
        View::render('admin/products', compact('title', 'products', 'categories', 'flashSuccess', 'flashError'));
    }

    public function save(): void
    {
        $admin = AuthMiddleware::requireRole('admin');
        // The front controller already checks CSRF for every POST.
        $id = ($_POST['product_id'] ?? '') === '' ? null : filter_var(Request::str('product_id'), FILTER_VALIDATE_INT);
        $categoryId = filter_var(Request::str('category_id'), FILTER_VALIDATE_INT);
        $name = trim(Request::str('product_name'));
        $description = trim(Request::str('description'));
        $price = trim(Request::str('price_rm'));
        $stock = trim(Request::str('stock_qty'));
        $auditReason = trim(Request::str('audit_reason'));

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

        if ($id !== null && $id < 1) {
            $errors[] = 'Invalid product ID.';
        }
        if ($errors) {
            $_SESSION['flash_error'] = implode(' ', $errors);
            Response::redirect('/admin/products');
        }

        $image = null;
        try {
            if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $upload = (new UploadService())->uploadProductImage($_FILES['product_image']);
                if (!$upload['ok']) {
                    throw new DomainException($upload['error']);
                }
                $image = $upload['filename'];
            }
            $values = [
                'category' => $categoryId, 'name' => $name, 'description' => $description,
                'price' => $price, 'stock' => (int) $stock, 'image' => $image,
                'available' => (int) (isset($_POST['is_available']) && (int) $stock > 0),
            ];
            (new Product(Database::pdo()))->save($id, $values, (int) $admin['user_id'], $auditReason);
            $_SESSION['flash_success'] = $id === null
                ? "New product '{$name}' was added successfully."
                : "Product '{$name}' was updated successfully and recorded in the Audit Log.";
        } catch (Throwable $error) {
            // A failed edit must never remove the previous photo.
            if ($image !== null) {
                @unlink(BASE_PATH . '/public/assets/uploads/products/' . $image);
            }
            error_log('[Product save] ' . $error->getMessage());
            $_SESSION['flash_error'] = match (true) {
                $error instanceof DomainException => $error->getMessage(),
                $error instanceof PDOException && ($error->errorInfo[1] ?? null) === 1062
                    => 'A product with this name already exists in the selected category.',
                default => 'Unable to save this product. Please check the category and try again.',
            };
        }
        Response::redirect('/admin/products');
    }
}
