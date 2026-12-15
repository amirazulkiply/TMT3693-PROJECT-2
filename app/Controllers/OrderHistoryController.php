<?php
namespace App\Controllers;

use PDO;
use Exception;

class OrderHistoryController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Member: View order history + status timeline
    public function index() {
        if (!isset($_SESSION['user_id'])) {
            header("Location: /login");
            exit;
        }

        $userId = (int)$_SESSION['user_id'];

        $stmt = $this->pdo->prepare("
            SELECT o.*, COUNT(oi.order_item_id) AS item_count
            FROM orders o
            LEFT JOIN order_items oi ON o.order_id = oi.order_id
            WHERE o.user_id = ?
            GROUP BY o.order_id
            ORDER BY o.created_at DESC
        ");
        $stmt->execute([$userId]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        require '../app/Views/member/order_history.php';
    }

    // Member: Secure receipt view (ownership check)
    public function receipt() {
        if (!isset($_SESSION['user_id'])) {
            header("Location: /login");
            exit;
        }

        $orderId = (int)($_GET['order_id'] ?? 0);
        $userId  = (int)$_SESSION['user_id'];
        $isAdmin = ($_SESSION['role'] ?? '') === 'admin';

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

            // Email notification log for this order
            $emailStmt = $this->pdo->prepare("
                SELECT * FROM email_notifications
                WHERE order_id = ? AND user_id = ?
                ORDER BY sent_at DESC
            ");
            $emailStmt->execute([$orderId, $order['user_id']]);
            $notifications = $emailStmt->fetchAll(PDO::FETCH_ASSOC);

            require '../app/Views/receipt.php';

        } catch (Exception $e) {
            error_log($e->getMessage());
            http_response_code(500);
            die("Unable to load receipt. Please try again later.");
        }
    }
}