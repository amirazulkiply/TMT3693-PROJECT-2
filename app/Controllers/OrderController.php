<?php
declare(strict_types=1);

namespace App\Controllers;

use PDO;
use Exception;
use App\Core\Database;
use App\Middleware\AuthMiddleware;

class OrderController {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::pdo();
    }

    /** Guests are sent to /login; logged-in non-admins get HTTP 403 (JSON for fetch() calls). */
    private function requireAdmin(): array {
        return AuthMiddleware::requireRole('admin');
    }

    public function index() {
        $this->requireAdmin();

        $stmt = $this->pdo->prepare("
            SELECT o.*, u.full_name AS customer_name
            FROM orders o
            JOIN users u ON o.user_id = u.user_id
            ORDER BY o.created_at DESC
        ");
        $stmt->execute();
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $title = "Manage Orders - KrafBorneo";
        ob_start();
        require __DIR__ . '/../Views/admin/orders.php';
        $content = ob_get_clean();
        require __DIR__ . '/../Views/layout.php';
    }

    public function updateStatus() {
        $admin = $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $order_id   = (int)($_POST['order_id'] ?? 0);
            $new_status = trim($_POST['new_status'] ?? '');
            $reason     = trim($_POST['reason'] ?? '');
            $admin_id   = (int)$admin['user_id'];

            if ($reason === '') {
                $_SESSION['error'] = "Audit reason is required for status changes.";
                header("Location: /admin/orders");
                exit;
            }

            $allowedTransitions = [
                'Pending Payment' => ['Confirmed', 'Cancelled', 'Failed'],
                'Confirmed'       => ['Processing', 'Cancelled'],
                'Processing'      => ['Completed', 'Cancelled'],
                'Completed'       => [],
                'Cancelled'       => [],
                'Failed'          => []
            ];

            try {
                $this->pdo->beginTransaction();

                $stmt = $this->pdo->prepare("SELECT order_status, user_id FROM orders WHERE order_id = ? FOR UPDATE");
                $stmt->execute([$order_id]);
                $order = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$order) throw new Exception("Order not found.");

                $current_status = $order['order_status'];

                if (!in_array($new_status, $allowedTransitions[$current_status])) {
                    throw new Exception("Invalid state transition from '$current_status' to '$new_status'.");
                }

                $updateStmt = $this->pdo->prepare("UPDATE orders SET order_status = ? WHERE order_id = ?");
                $updateStmt->execute([$new_status, $order_id]);

                if ($new_status === 'Cancelled') {
                    $itemStmt = $this->pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
                    $itemStmt->execute([$order_id]);
                    $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

                    $restoreStmt = $this->pdo->prepare("UPDATE products SET stock_qty = stock_qty + ?, is_available = 1 WHERE product_id = ?");
                    foreach ($items as $item) {
                        $restoreStmt->execute([$item['quantity'], $item['product_id']]);
                    }
                }

                $auditStmt = $this->pdo->prepare("
                    INSERT INTO audit_logs (admin_user_id, action_type, target_id, old_value, new_value, reason)
                    VALUES (?, 'ORDER_STATUS_CHANGE', ?, ?, ?, ?)
                ");
                $auditStmt->execute([$admin_id, $order_id, $current_status, $new_status, $reason]);

                $emailStmt = $this->pdo->prepare("
                    INSERT INTO email_notifications (order_id, user_id, subject, body, sent_at)
                    VALUES (?, ?, ?, ?, NOW())
                ");
                $subject = "KrafBorneo Order Update: Order #$order_id is now $new_status";
                $body = "Your order status has been updated from $current_status to $new_status. Reason: $reason";
                $emailStmt->execute([$order_id, $order['user_id'], $subject, $body]);

                $this->pdo->commit();
                $_SESSION['flash'] = "Order #$order_id updated to $new_status successfully.";
                header("Location: /admin/orders");
                exit;

            } catch (Exception $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                $_SESSION['error'] = $e->getMessage();
                header("Location: /admin/orders");
                exit;
            }
        }
    }

    public function adminDashboard() {
        $this->requireAdmin();

        $stats = [
            'total_sales'    => $this->pdo->query("SELECT COALESCE(SUM(total_rm), 0) FROM orders WHERE order_status = 'Completed'")->fetchColumn(),
            'total_orders'   => $this->pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
            'total_members'  => $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'member'")->fetchColumn(),
            'total_products' => $this->pdo->query("SELECT COUNT(*) FROM products")->fetchColumn(),
            'low_stock'      => $this->pdo->query("SELECT COUNT(*) FROM products WHERE stock_qty <= 5")->fetchColumn(),
        ];

        $recentStmt = $this->pdo->prepare("
            SELECT o.*, u.full_name AS customer_name
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.user_id
            ORDER BY o.created_at DESC
            LIMIT 5
        ");
        $recentStmt->execute();
        $recentOrders = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

        $title = "Admin Dashboard - KrafBorneo";
        ob_start();
        require __DIR__ . '/../Views/admin/dashboard.php';
        $content = ob_get_clean();
        require __DIR__ . '/../Views/layout.php';
    }
}