<?php
declare(strict_types=1);

namespace App\Controllers;

use PDO;
use Exception;
use App\Core\Database;
use App\Core\Response;
use App\Core\View;
use App\Middleware\AuthMiddleware;

class AuditLogController {

    public function index() {
        AuthMiddleware::requireRole('admin');

        $pdo = Database::pdo();
        $filterAction = is_string($_GET['action'] ?? null) ? trim($_GET['action']) : '';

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

        } catch (Exception $e) {
            error_log($e->getMessage());
            Response::error(500, 'Unable to load audit logs. Please try again later.');
        }

        // The shared renderer also shows pending flash messages, like every other page.
        $title = "Audit Trail - KrafBorneo";
        View::render('admin/audit_explorer', compact('title', 'logs', 'filterAction'));
    }
}