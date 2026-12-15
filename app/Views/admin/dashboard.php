<?php
// app/Views/admin/dashboard.php
// Expects: $stats (array), $recentOrders (array)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - KrafBorneo</title>
    <style>
        body { font-family: Georgia, serif; background: #f7f4ef; margin: 0; padding: 20px; }
        .container { max-width: 1100px; margin: auto; }
        h1 { color: #1c3f34; margin-bottom: 6px; }
        .subtitle { color: #666; margin-bottom: 24px; }
        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 28px; }
        .kpi-card { background: #fff; border: 1px solid #e2ddd5; border-radius: 8px; padding: 18px; box-shadow: 0 2px 6px rgba(0,0,0,0.04); }
        .kpi-card h3 { margin: 0 0 8px; font-size: 13px; color: #777; text-transform: uppercase; letter-spacing: 0.5px; }
        .kpi-card .value { font-size: 28px; font-weight: bold; color: #1c3f34; }
        .admin-actions { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 30px; }
        .action-card { display: block; background: #1c3f34; color: #fff; text-decoration: none; padding: 20px; border-radius: 8px; transition: opacity 0.2s; }
        .action-card:hover { opacity: 0.88; }
        .action-card.secondary { background: #fff; color: #1c3f34; border: 2px solid #1c3f34; }
        .action-card h2 { margin: 0 0 6px; font-size: 18px; }
        .action-card p { margin: 0; font-size: 13px; opacity: 0.85; }
        table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; }
        th, td { padding: 10px 12px; border-bottom: 1px solid #eee; text-align: left; font-size: 14px; }
        th { background: #1c3f34; color: #fff; }
        .badge { padding: 3px 8px; border-radius: 12px; font-size: 12px; color: #fff; }
    </style>
</head>
<body>
<div class="container">
    <h1>Admin Dashboard</h1>
    <p class="subtitle">KrafBorneo — Sarawak Heritage Craft & Souvenir Store</p>

    <!-- KPI Cards -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <h3>Total Sales</h3>
            <div class="value">RM <?= number_format($stats['total_sales'] ?? 0, 2) ?></div>
        </div>
        <div class="kpi-card">
            <h3>Orders</h3>
            <div class="value"><?= (int)($stats['total_orders'] ?? 0) ?></div>
        </div>
        <div class="kpi-card">
            <h3>Members</h3>
            <div class="value"><?= (int)($stats['total_members'] ?? 0) ?></div>
        </div>
        <div class="kpi-card">
            <h3>Products</h3>
            <div class="value"><?= (int)($stats['total_products'] ?? 0) ?></div>
        </div>
        <div class="kpi-card">
            <h3>Low Stock (≤5)</h3>
            <div class="value"><?= (int)($stats['low_stock'] ?? 0) ?></div>
        </div>
    </div>

    <!-- Big Navigation Cards -->
    <div class="admin-actions">
        <a href="/admin/orders" class="action-card">
            <h2>Manage Orders</h2>
            <p>Update order status (State Machine) &amp; trigger receipts/emails.</p>
        </a>
        <a href="/admin/audit-logs" class="action-card">
            <h2>Audit Trail</h2>
            <p>View all admin price, stock, and order-status changes.</p>
        </a>
        <a href="/admin/products" class="action-card secondary">
            <h2>Manage Products</h2>
            <p>Add, edit, or restock Sarawak craft products.</p>
        </a>
    </div>

    <!-- Recent Orders -->
    <h2>Recent Orders</h2>
    <table>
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
            <tr><td colspan="5" style="text-align:center;">No orders yet.</td></tr>
        <?php else: ?>
            <?php foreach ($recentOrders as $o): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($o['order_number']) ?></strong></td>
                    <td><?= htmlspecialchars($o['customer_name'] ?? '—') ?></td>
                    <td><?= number_format($o['total_rm'], 2) ?></td>
                    <td><span class="badge" style="background:#2980b9;"><?= htmlspecialchars($o['order_status']) ?></span></td>
                    <td><?= htmlspecialchars($o['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>