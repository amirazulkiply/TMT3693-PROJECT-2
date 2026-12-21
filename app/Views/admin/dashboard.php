<?php
// app/Views/admin/dashboard.php
?>
<div class="admin-wrap">
    <div class="admin-header">
        <h1>Admin Dashboard</h1>
        <a href="/admin/analytics" class="admin-link">Analytics &rarr;</a>
    </div>
    <p class="admin-subtitle">KrafBorneo — Sarawak Heritage Craft &amp; Souvenir Store</p>

    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-label">Total Sales</div>
            <div class="kpi-value">RM <?= number_format((float)($stats['total_sales'] ?? 0), 2) ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Orders</div>
            <div class="kpi-value"><?= (int)($stats['total_orders'] ?? 0) ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Members</div>
            <div class="kpi-value"><?= (int)($stats['total_members'] ?? 0) ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Products</div>
            <div class="kpi-value"><?= (int)($stats['total_products'] ?? 0) ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Low Stock (≤5)</div>
            <div class="kpi-value"><?= (int)($stats['low_stock'] ?? 0) ?></div>
        </div>
    </div>

    <div class="action-grid">
        <a href="/admin/orders" class="action-card">
            <h2>Manage Orders</h2>
            <p>Update order status &amp; trigger receipts/emails.</p>
        </a>
        <a href="/admin/audit-logs" class="action-card">
            <h2>Audit Trail</h2>
            <p>View admin price, stock, and order-status changes.</p>
        </a>
        <a href="/admin/products" class="action-card secondary">
            <h2>Manage Products</h2>
            <p>Add, edit, or restock Sarawak craft products.</p>
        </a>
    </div>

    <h2>Recent Orders</h2>
    <table class="admin-table">
        <thead>
            <tr>
                <th>Order #</th>
                <th>Customer</th>
                <th>Total (RM)</th>
                <th>Status</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($recentOrders)): ?>
            <tr><td colspan="5" class="text-center">No orders yet.</td></tr>
        <?php else: ?>
            <?php foreach ($recentOrders as $o): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($o['order_number'] ?? '') ?></strong></td>
                    <td><?= htmlspecialchars($o['customer_name'] ?? '—') ?></td>
                    <td><?= number_format((float)($o['total_rm'] ?? 0), 2) ?></td>
                    <td><span class="admin-badge"><?= htmlspecialchars($o['order_status'] ?? '') ?></span></td>
                    <td><?= htmlspecialchars($o['created_at'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>