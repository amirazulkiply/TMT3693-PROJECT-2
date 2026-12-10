<!-- app/Views/admin/audit_explorer.php -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Audit Trail Explorer - Admin</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; padding: 20px; }
        .container { max-width: 1000px; margin: auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; font-size: 14px; }
        th { background: #2c3e50; color: white; }
        tr:nth-child(even) { background: #f9f9f9; }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; color: white; }
        .bg-price { background: #e74c3c; }
        .bg-stock { background: #f39c12; }
        .bg-status { background: #3498db; }
        .filter-form select { padding: 8px; border-radius: 4px; border: 1px solid #ccc; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h2>Admin Audit Trail Explorer</h2>
        <a href="/admin/dashboard" style="text-decoration: none; color: #3498db;">&larr; Back to Dashboard</a>
    </div>

    <!-- Filter Form -->
    <div class="filter-form">
        <form method="GET" action="/admin/audit-logs">
            <label for="action"><strong>Filter by Action:</strong></label>
            <select name="action" id="action" onchange="this.form.submit()">
                <option value="">All Actions</option>
                <option value="PRICE_CHANGE" <?= $filterAction === 'PRICE_CHANGE' ? 'selected' : '' ?>>Price Changes</option>
                <option value="STOCK_CHANGE" <?= $filterAction === 'STOCK_CHANGE' ? 'selected' : '' ?>>Stock Changes</option>
                <option value="ORDER_STATUS_CHANGE" <?= $filterAction === 'ORDER_STATUS_CHANGE' ? 'selected' : '' ?>>Order Status Changes</option>
            </select>
        </form>
    </div>

    <!-- Audit Log Table -->
    <table>
        <thead>
            <tr>
                <th>Log ID</th>
                <th>Date & Time</th>
                <th>Admin</th>
                <th>Action Type</th>
                <th>Target ID</th>
                <th>Old Value</th>
                <th>New Value</th>
                <th>Reason</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($logs)): ?>
                <tr><td colspan="8" style="text-align: center;">No audit logs found.</td></tr>
            <?php else: ?>
                <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?= htmlspecialchars($log['log_id']) ?></td>
                    <td><?= htmlspecialchars($log['created_at']) ?></td>
                    <td><?= htmlspecialchars($log['admin_name']) ?></td>
                    <td>
                        <?php 
                            // Assign CSS classes based on action type for colored badges
                            $badgeClass = 'bg-status';
                            if ($log['action_type'] === 'PRICE_CHANGE') $badgeClass = 'bg-price';
                            if ($log['action_type'] === 'STOCK_CHANGE') $badgeClass = 'bg-stock';
                        ?>
                        <span class="badge <?= $badgeClass ?>">
                            <?= htmlspecialchars($log['action_type']) ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($log['target_id']) ?></td>
                    <td><?= htmlspecialchars($log['old_value']) ?></td>
                    <td><?= htmlspecialchars($log['new_value']) ?></td>
                    <td><?= htmlspecialchars($log['reason'] ?? '-') ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>