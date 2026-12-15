<!-- app/Views/admin/orders.php -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Orders - Admin</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f4f6f9; }
        .container { max-width: 1000px; margin: auto; background: white; padding: 20px; border-radius: 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background: #2c3e50; color: white; }
        .status-badge { padding: 4px 8px; border-radius: 4px; font-weight: bold; font-size: 12px; }
        .status-Pending { background: #f39c12; color: white; }
        .status-Confirmed { background: #3498db; color: white; }
        .status-Processing { background: #9b59b6; color: white; }
        .status-Completed { background: #2ecc71; color: white; }
        .status-Cancelled { background: #e74c3c; color: white; }
        .action-form { display: flex; gap: 5px; }
        .action-form select { padding: 5px; }
        .action-form button { padding: 5px 10px; background: #2c3e50; color: white; border: none; cursor: pointer; border-radius: 4px; }
    </style>
</head>
<body>

<div class="container">
    <h2>Order Management</h2>
    
    <!-- Flash Messages (Success or Error from your state machine) -->
    <?php if (isset($_SESSION['flash'])): ?>
        <p style="color: green; font-weight: bold;"><?= $_SESSION['flash']; unset($_SESSION['flash']); ?></p>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <p style="color: red; font-weight: bold;"><?= $_SESSION['error']; unset($_SESSION['error']); ?></p>
    <?php endif; ?>

    <table>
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
            <?php foreach ($orders as $order): ?>
            <tr>
                <td><strong><?= htmlspecialchars($order['order_number']) ?></strong></td>
                <td><?= htmlspecialchars($order['customer_name']) ?></td>
                <td><?= number_format($order['total_rm'], 2) ?></td>
                <td>
                    <!-- Clean up the class name so "Pending Payment" becomes "Pending" for CSS -->
                    <span class="status-badge status-<?= explode(' ', $order['order_status'])[0] ?>">
                        <?= htmlspecialchars($order['order_status']) ?>
                    </span>
                </td>
                <td>
                    <form method="POST" action="/admin/orders/status" class="action-form">
                        <!-- ADDED CSRF TOKEN HERE -->
                        <input type="hidden" name="csrf_token" value="<?= \App\Core\Csrf::token() ?>">
                        <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                        
                        <select name="new_status" required>
                            <option value="">Select Action...</option>
                            <option value="Confirmed">Confirm Order</option>
                            <option value="Processing">Start Processing</option>
                            <option value="Completed">Mark as Completed</option>
                            <option value="Cancelled">Cancel Order</option>
                            <option value="Failed">Mark as Failed</option>
                        </select>
                        
                        <input type="text" name="reason" placeholder="Audit reason (required)" required style="padding:5px;">
                        <button type="submit">Update</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

</body>
</html>