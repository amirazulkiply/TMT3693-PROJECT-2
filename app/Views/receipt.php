<?php
// app/Views/receipt.php
// Expects: $order (array), $items (array), $notifications (array)
?>
<div class="admin-wrap">
    <div class="receipt-box">

        <div class="receipt-header">
            <h2>KrafBorneo</h2>
            <p>Sarawak Heritage Craft &amp; Souvenir Online Store</p>
        </div>

        <p><strong>Order Number:</strong> <?= htmlspecialchars($order['order_number']) ?></p>
        <p><strong>Date:</strong> <?= htmlspecialchars($order['created_at']) ?></p>
        <p><strong>Customer:</strong> <?= htmlspecialchars($order['full_name']) ?> (<?= htmlspecialchars($order['email']) ?>)</p>
        <p><strong>Delivery Address:</strong> <?= htmlspecialchars($order['delivery_address']) ?></p>
        <p><strong>Status:</strong> <?= htmlspecialchars($order['order_status']) ?></p>

        <table class="admin-table" style="width:100%; border-collapse:collapse; margin-top:20px;">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Unit Price (RM)</th>
                    <th>Total (RM)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['product_name']) ?></td>
                    <td><?= (int)$item['quantity'] ?></td>
                    <td><?= number_format((float)$item['unit_price_snapshot'], 2) ?></td>
                    <td><?= number_format((float)$item['line_total_rm'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="receipt-totals-right">
            <div>
                <p>Subtotal: RM <?= number_format((float)$order['subtotal_rm'], 2) ?></p>
                <p>Shipping: RM <?= number_format((float)$order['shipping_rm'], 2) ?></p>
                <p class="total-line">Total: RM <?= number_format((float)$order['total_rm'], 2) ?></p>

                <div class="no-print">
                    <button type="button" class="receipt-btn" onclick="window.print(); return false;">
                        Print Receipt
                    </button>
                </div>
            </div>
        </div>

        <?php if (!empty($notifications)): ?>
            <hr style="margin:30px 0; border:none; border-top:1px solid #eee;">
            <h3>Email Notification Log</h3>
            <?php foreach ($notifications as $n): ?>
                <div class="email-log">
                    <strong><?= htmlspecialchars($n['subject']) ?></strong><br>
                    <small><?= htmlspecialchars($n['sent_at']) ?></small>
                    <p><?= nl2br(htmlspecialchars($n['body'])) ?></p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>