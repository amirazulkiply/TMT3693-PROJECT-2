<?php
declare(strict_types=1);

namespace App\Controllers;

use PDO;
use Exception;
use App\Core\Database; // Use the Database class

class OrderController {
    
    // Show all orders for the admin to manage
    public function index() {
        // Get the database connection using the exact method from Database.php
        $pdo = Database::pdo(); 

        // 1. Security Check
        if (!isset($_SESSION['uid'])) {
            http_response_code(403);
            die("Unauthorized access. Please log in.");
        }

        // Check if admin
        $stmt = $pdo->prepare("SELECT role FROM users WHERE user_id = ?");
        $stmt->execute([$_SESSION['uid']]);
        $user = $stmt->fetch();
        
        if (!$user || $user['role'] !== 'admin') {
            http_response_code(403);
            die("Unauthorized access. Admin only.");
        }

        // 2. Fetch all orders
        try {
            $stmt = $pdo->prepare("
                SELECT o.*, u.full_name AS customer_name 
                FROM orders o 
                JOIN users u ON o.user_id = u.user_id 
                ORDER BY o.created_at DESC
            ");
            $stmt->execute();
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die("DATABASE ERROR: " . $e->getMessage());
        }

        // 3. Load the view
        require '../app/Views/admin/orders.php';
    }

    // Admin updates order status
    public function updateStatus() {
        $pdo = Database::pdo(); // Get connection here too

        // 1. Security Check
        if (!isset($_SESSION['uid'])) {
            http_response_code(403);
            die("Unauthorized access.");
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $order_id = $_POST['order_id'];
            $new_status = $_POST['new_status'];
            $admin_id = $_SESSION['uid'];

            // 2. Valid State Transitions Matrix
            $allowedTransitions = [
                'Pending Payment' => ['Confirmed', 'Cancelled', 'Failed'],
                'Confirmed'       => ['Processing', 'Cancelled'],
                'Processing'      => ['Completed', 'Cancelled'],
                'Completed'       => [],
                'Cancelled'       => [],
                'Failed'          => []
            ];

            try {
                $pdo->beginTransaction();

                // 3. Lock the row and get current status
                $stmt = $pdo->prepare("SELECT order_status FROM orders WHERE order_id = ? FOR UPDATE");
                $stmt->execute([$order_id]);
                $order = $stmt->fetch();

                if (!$order) {
                    throw new Exception("Order not found.");
                }

                $current_status = $order['order_status'];

                // 4. Validate the transition
                if (!in_array($new_status, $allowedTransitions[$current_status])) {
                    throw new Exception("Invalid state transition from '$current_status' to '$new_status'.");
                }

                // 5. Update the order
                $updateStmt = $pdo->prepare("UPDATE orders SET order_status = ? WHERE order_id = ?");
                $updateStmt->execute([$new_status, $order_id]);

                // 6. Write to Audit Log
                $auditStmt = $pdo->prepare("
                    INSERT INTO audit_logs (admin_user_id, action_type, target_id, old_value, new_value, reason) 
                    VALUES (?, 'ORDER_STATUS_CHANGE', ?, ?, ?, 'Admin status update')
                ");
                $auditStmt->execute([$admin_id, $order_id, $current_status, $new_status]);

                $pdo->commit();
                
                $_SESSION['flash'] = "Order #$order_id updated to $new_status successfully.";
                header("Location: /admin/orders"); 
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $_SESSION['error'] = $e->getMessage();
                header("Location: /admin/orders"); 
                exit;
            }
        }
    }
}