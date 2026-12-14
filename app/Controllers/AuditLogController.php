<?php
declare(strict_types=1);

namespace App\Controllers;

use PDO;
use Exception;
use App\Core\Database;

class AuditLogController {
    
    // Show the audit logs for the admin
    public function index() {
        // Get the database connection properly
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

        // 2. Get filter from URL
        $filterAction = $_GET['action'] ?? '';

        try {
            // 3. Build the SQL Query
            $sql = "
                SELECT a.*, u.full_name AS admin_name 
                FROM audit_logs a 
                JOIN users u ON a.admin_user_id = u.user_id 
            ";
            
            if (!empty($filterAction)) {
                $sql .= " WHERE a.action_type = :action_type";
            }
            
            $sql .= " ORDER BY a.created_at DESC";

            $stmt = $pdo->prepare($sql);
            
            if (!empty($filterAction)) {
                $stmt->bindValue(':action_type', $filterAction);
            }
            
            $stmt->execute();
            $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // 4. Load the view
            require '../app/Views/admin/audit_explorer.php';

        } catch (Exception $e) {
            die("DATABASE ERROR: " . $e->getMessage());
        }
    }
}