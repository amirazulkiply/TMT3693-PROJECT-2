<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Middleware\AuthMiddleware;
use App\Models\Product;
use App\Services\UploadService;
use DomainException;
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

        require BASE_PATH . '/app/Views/admin/products.php';
    }

    public function save(): void
    {
        $admin = AuthMiddleware::requireRole('admin');
        $id = ($_POST['id'] ?? '') === '' ? null : filter_var(Request::str('id'), FILTER_VALIDATE_INT);
        $category = filter_var(Request::str('category_id'), FILTER_VALIDATE_INT);
        $name = trim(Request::str('name'));
        $description = trim(Request::str('description'));
        $price = trim(Request::str('price'));
        $stock = filter_var(Request::str('stock'), FILTER_VALIDATE_INT);

        // Check database limits before saving a file or changing any rows.
        if (($id !== null && $id < 1) || $category < 1 || $name === '' || mb_strlen($name) > 100
            || strlen($description) > 65535 || !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $price)
            || (float) $price <= 0 || $stock === false || $stock < 0 || $stock > 2147483647) {
            $_SESSION['flash_error'] = 'Check the product name, category, price and stock quantity.';
            Response::redirect('/admin/products');
        }

        $image = null;
        try {
            if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $image = (new UploadService())->uploadProductImage($_FILES['image']);
            }
            $values = compact('category', 'name', 'description', 'price', 'stock', 'image');
            $values['available'] = (int) ($stock > 0);
            (new Product(Database::pdo()))->save($id, $values, (int) $admin['user_id']);
            $_SESSION['flash_success'] = $id === null ? 'Product added successfully.' : 'Product updated successfully.';
        } catch (Throwable $error) {
            // Only discard a new file from this request, never the previous product photo.
            if ($image !== null) {
                @unlink(BASE_PATH . '/public' . $image);
            }
            error_log('[Product save] ' . $error->getMessage());
            $_SESSION['flash_error'] = $error instanceof DomainException
                ? $error->getMessage()
                : 'Unable to save this product. Check the category and make sure the name is unique in it.';
        }
        Response::redirect('/admin/products');
    }
}
