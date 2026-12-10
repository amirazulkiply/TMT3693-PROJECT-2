<?php
// app/Controllers/OrderController.php (adjust path if your folder is different)

class OrderController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
        // Show all orders for the admin to manage
    public function index() {
        // 1. Security Check
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            http_response_code(403);
            die("Unauthorized access.");
        }

        // 2. Fetch all orders with the user's name
        $stmt = $this->pdo->prepare("
            SELECT o.*, u.full_name AS customer_name 
            FROM orders o 
            JOIN users u ON o.user_id = u.user_id 
            ORDER BY o.created_at DESC
        ");
        $stmt->execute();
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 3. Load the view (we will create this file in the next step)
        require '../app/Views/admin/orders.php';
    }

    // Admin updates order status
    public function updateStatus() {
        // 1. Security Check
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            http_response_code(403);
            die("Unauthorized access.");
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $order_id = $_POST['order_id'];
            $new_status = $_POST['new_status'];
            $admin_id = $_SESSION['user_id'];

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
                $this->pdo->beginTransaction();

                // 3. Lock the row and get current status
                $stmt = $this->pdo->prepare("SELECT order_status FROM orders WHERE order_id = ? FOR UPDATE");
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
                $updateStmt = $this->pdo->prepare("UPDATE orders SET order_status = ? WHERE order_id = ?");
                $updateStmt->execute([$new_status, $order_id]);

                // 6. Write to Audit Log (Member 7 & 5 requirement)
                $auditStmt = $this->pdo->prepare("
                    INSERT INTO audit_logs (admin_user_id, action_type, target_id, old_value, new_value, reason) 
                    VALUES (?, 'ORDER_STATUS_CHANGE', ?, ?, ?, 'Admin status update')
                ");
                $auditStmt->execute([$admin_id, $order_id, $current_status, $new_status]);

                // 7. (Optional) Trigger email notification here
                
                $this->pdo->commit();
                
                // Redirect back with success message
                $_SESSION['flash'] = "Order #$order_id updated to $new_status successfully.";
                header("Location: /admin/orders"); // Change this to your actual admin orders route
                exit;

            } catch (Exception $e) {
                $this->pdo->rollBack();
                $_SESSION['error'] = $e->getMessage();
                header("Location: /admin/orders"); // Change this to your actual route
                exit;
            }
        }
    }
}