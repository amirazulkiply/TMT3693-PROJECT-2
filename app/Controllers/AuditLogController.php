<?php
// app/Controllers/AuditLogController.php

class AuditLogController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Fetch logs with optional filtering by action type
    public function index() {
        // 1. Security Check
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            http_response_code(403);
            die("Unauthorized access.");
        }

        // 2. Get filter from URL (e.g., ?action=PRICE_CHANGE)
        $filterAction = $_GET['action'] ?? '';

        try {
            // 3. Build the SQL Query using JOIN to get the Admin's name
            $sql = "
                SELECT a.*, u.full_name AS admin_name 
                FROM audit_logs a 
                JOIN users u ON a.admin_user_id = u.user_id 
            ";
            
            // Apply filter if selected
            if (!empty($filterAction)) {
                $sql .= " WHERE a.action_type = :action_type";
            }
            
            $sql .= " ORDER BY a.created_at DESC";

            $stmt = $this->pdo->prepare($sql);
            
            if (!empty($filterAction)) {
                $stmt->bindValue(':action_type', $filterAction);
            }
            
            $stmt->execute();
            $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // 4. Load the view and pass the $logs and $filterAction to it
            require '../app/Views/admin/audit_explorer.php';

        } catch (Exception $e) {
            // Conceal error from user (Rubric E2)
            error_log($e->getMessage());
            die("An error occurred while fetching audit logs.");
        }
    }
}