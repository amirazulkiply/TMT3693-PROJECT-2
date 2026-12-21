<?php
// app/Views/admin/orders.php
?>
<div class="admin-wrap">
    <div class="admin-header">
        <h1>Manage Orders</h1>
        <a href="/admin" class="admin-link">&larr; Back to Dashboard</a>
    </div>

    <?php if (!empty($_SESSION['order_success'])): ?>
        <p class="admin-alert success"><?= htmlspecialchars($_SESSION['order_success']); unset($_SESSION['order_success']); ?></p>
    <?php endif; ?>
    <?php if (!empty($_SESSION['error'])): ?>
        <p class="admin-alert error"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></p>
    <?php endif; ?>

    <?php
    $allowedTransitions = [
        'Pending Payment' => ['Confirmed', 'Cancelled', 'Failed'],
        'Confirmed'       => ['Processing', 'Cancelled'],
        'Processing'      => ['Completed', 'Cancelled'],
        'Completed'       => [],
        'Cancelled'       => [],
        'Failed'          => [],
    ];
    ?>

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
                <?php
                $current = $order['order_status'];
                $options = $allowedTransitions[$current] ?? [];
                ?>
                <tr>
                    <td><strong><?= htmlspecialchars($order['order_number']) ?></strong></td>
                    <td><?= htmlspecialchars($order['customer_name']) ?></td>
                    <td><?= number_format((float)$order['total_rm'], 2) ?></td>
                    <td><span class="admin-badge"><?= htmlspecialchars($current) ?></span></td>
                    <td>
                        <?php if (empty($options)): ?>
                            <span class="muted">No further changes allowed</span>
                        <?php else: ?>
                            <form method="POST" action="/admin/orders/status" class="order-status-form">
                                <?= \App\Core\Csrf::field() ?>
                                <input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>">
                                <select name="new_status" required>
                                    <option value="">Select...</option>
                                    <?php foreach ($options as $opt): ?>
                                        <option value="<?= htmlspecialchars($opt) ?>"><?= htmlspecialchars($opt) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" name="reason" placeholder="Audit reason (required)" required>
                                <button type="submit">Update</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>