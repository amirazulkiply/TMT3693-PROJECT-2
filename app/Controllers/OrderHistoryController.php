<?php
declare(strict_types=1);

namespace App\Controllers;

use PDO;
use Exception;
use App\Core\Database;
use App\Core\View;
use App\Middleware\AuthMiddleware;

class OrderHistoryController {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::pdo();
    }

    // Member: View order history + status timeline
    public function index() {
        $user = AuthMiddleware::requireLogin();

        $userId = (int)$user['user_id'];

        $stmt = $this->pdo->prepare("
            SELECT o.*, (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi
                         WHERE oi.order_id = o.order_id) AS item_count
            FROM orders o
            WHERE o.user_id = ?
            ORDER BY o.created_at DESC
        ");
        $stmt->execute([$userId]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $title = "My Orders - KrafBorneo";
        View::render('member/order_history', compact('title', 'orders'));
    }

    // Member: Secure receipt view (ownership check)
    public function receipt() {
        $user = AuthMiddleware::requireLogin();

        $orderId = (int)($_GET['order_id'] ?? 0);
        $userId  = (int)$user['user_id'];
        $isAdmin = ($user['role'] ?? '') === 'admin';

        try {
            $sql = "
                SELECT o.*, u.full_name, u.email
                FROM orders o
                JOIN users u ON o.user_id = u.user_id
                WHERE o.order_id = ?
            ";
            if (!$isAdmin) {
                $sql .= " AND o.user_id = ?";
            }

            $stmt = $this->pdo->prepare($sql);
            if ($isAdmin) {
                $stmt->execute([$orderId]);
            } else {
                $stmt->execute([$orderId, $userId]);
            }
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                http_response_code(403);
                die("Order not found or unauthorized access.");
            }

            $itemStmt = $this->pdo->prepare("
                SELECT oi.*, p.product_name
                FROM order_items oi
                JOIN products p ON oi.product_id = p.product_id
                WHERE oi.order_id = ?
            ");
            $itemStmt->execute([$orderId]);
            $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

            // Email notification log (safe if table not created yet)
            $notifications = [];
            try {
                $emailStmt = $this->pdo->prepare("
                    SELECT * FROM email_notifications
                    WHERE order_id = ? AND user_id = ?
                    ORDER BY sent_at DESC
                ");
                $emailStmt->execute([$orderId, $order['user_id']]);
                $notifications = $emailStmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $ignore) {
                // Table missing or not migrated yet: continue without email log
            }

            $title = "Receipt - KrafBorneo";
            View::render('receipt', compact('title', 'order', 'items', 'notifications'));

        } catch (Exception $e) {
            error_log($e->getMessage());
            http_response_code(500);
            die("Unable to load receipt. Please try again later.");
        }
    }
}