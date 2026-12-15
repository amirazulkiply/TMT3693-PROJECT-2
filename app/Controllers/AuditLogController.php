<?php
declare(strict_types=1);

namespace App\Controllers;

use PDO;
use Exception;
use App\Core\Database;
use App\Services\Auth;

class AuditLogController {

    public function index() {
        $user = Auth::user();
        if (!$user || ($user['role'] ?? '') !== 'admin') {
            http_response_code(403);
            die("Unauthorized access. Admin only.");
        }

        $pdo = Database::pdo();
        $filterAction = trim($_GET['action'] ?? '');

        try {
            $sql = "
                SELECT a.*, u.full_name AS admin_name
                FROM audit_logs a
                JOIN users u ON a.admin_user_id = u.user_id
            ";
            if ($filterAction !== '') {
                $sql .= " WHERE a.action_type = :action_type";
            }
            $sql .= " ORDER BY a.created_at DESC";

            $stmt = $pdo->prepare($sql);
            if ($filterAction !== '') {
                $stmt->bindValue(':action_type', $filterAction);
            }
            $stmt->execute();
            $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $title = "Audit Trail - KrafBorneo";
            ob_start();
            require __DIR__ . '/../Views/admin/audit_explorer.php';
            $content = ob_get_clean();
            require __DIR__ . '/../Views/layout.php';

        } catch (Exception $e) {
            error_log($e->getMessage());
            http_response_code(500);
            die("Unable to load audit logs. Please try again later.");
        }
    }
}