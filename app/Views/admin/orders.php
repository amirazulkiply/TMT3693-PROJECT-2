<?php
// app/Views/admin/orders.php
?>
<div class="admin-wrap">
    <div class="admin-header">
        <h1>Manage Orders</h1>
        <a href="/admin" class="admin-link">&larr; Back to Dashboard</a>
    </div>

    <?php if (!empty($_SESSION['flash'])): ?>
        <p class="admin-alert success"><?= htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?></p>
    <?php endif; ?>
    <?php if (!empty($_SESSION['error'])): ?>
        <p class="admin-alert error"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></p>
    <?php endif; ?>

    <table class="admin-table">
        <thead>
            <tr>
                <th>Order Number</th>
                <th>Customer</th>
                <th>Total (RM)</th>
                <th>Current Status</th>
                <th>Update Status</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($orders)): ?>
            <tr><td colspan="5" class="text-center">No orders found.</td></tr>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($order['order_number']) ?></strong></td>
                    <td><?= htmlspecialchars($order['customer_name']) ?></td>
                    <td><?= number_format((float)$order['total_rm'], 2) ?></td>
                    <td><span class="admin-badge"><?= htmlspecialchars($order['order_status']) ?></span></td>
                    <td>
                        <form method="POST" action="/admin/orders/status" class="order-status-form">
                            <input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>">
                            <select name="new_status" required>
                                <option value="">Select...</option>
                                <option value="Confirmed">Confirmed</option>
                                <option value="Processing">Processing</option>
                                <option value="Completed">Completed</option>
                                <option value="Cancelled">Cancelled</option>
                                <option value="Failed">Failed</option>
                            </select>
                            <input type="text" name="reason" placeholder="Audit reason (required)" required>
                            <button type="submit">Update</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>