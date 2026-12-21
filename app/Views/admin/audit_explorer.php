<?php
// app/Views/admin/audit_explorer.php
?>
<div class="admin-wrap">
    <div class="admin-header">
        <h1>Admin Audit Trail Explorer</h1>
        <a href="/admin" class="admin-link">&larr; Back to Dashboard</a>
    </div>

    <form method="GET" action="/admin/audit-logs" class="audit-filter">
        <label for="action"><strong>Filter by Action:</strong></label>
        <select name="action" id="action">
            <option value="">All Actions</option>
            <option value="PRODUCT_CREATE" <?= $filterAction === 'PRODUCT_CREATE' ? 'selected' : '' ?>>New Products</option>
            <option value="CREATE_PRODUCT" <?= $filterAction === 'CREATE_PRODUCT' ? 'selected' : '' ?>>Product Creation</option>
            <option value="UPDATE_PRODUCT" <?= $filterAction === 'UPDATE_PRODUCT' ? 'selected' : '' ?>>Product Edits</option>
            <option value="PRICE_CHANGE" <?= $filterAction === 'PRICE_CHANGE' ? 'selected' : '' ?>>Price Changes</option>
            <option value="STOCK_CHANGE" <?= $filterAction === 'STOCK_CHANGE' ? 'selected' : '' ?>>Stock Changes</option>
            <option value="ORDER_STATUS_CHANGE" <?= $filterAction === 'ORDER_STATUS_CHANGE' ? 'selected' : '' ?>>Order Status Changes</option>
        </select>
    </form>

    <table class="admin-table">
        <thead>
            <tr>
                <th>Log ID</th>
                <th>Date &amp; Time</th>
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
            <tr><td colspan="8" class="text-center">No audit logs found.</td></tr>
        <?php else: ?>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?= htmlspecialchars((string)$log['log_id']) ?></td>
                    <td><?= htmlspecialchars($log['created_at']) ?></td>
                    <td><?= htmlspecialchars($log['admin_name']) ?></td>
                    <td><span class="admin-badge badge-<?= e(strtolower($log['action_type'])) ?>"><?= htmlspecialchars($log['action_type']) ?></span></td>
                    <td><?= htmlspecialchars((string)$log['target_id']) ?></td>
                    <td><?= htmlspecialchars((string)($log['old_value'] ?? '')) ?></td>
                    <td><?= htmlspecialchars((string)($log['new_value'] ?? '')) ?></td>
                    <td><?= htmlspecialchars($log['reason'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>