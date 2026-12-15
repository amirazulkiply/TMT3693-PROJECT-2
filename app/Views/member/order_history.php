<?php
// app/Views/member/order_history.php
?>
<div class="admin-wrap">
    <div class="admin-header">
        <h1>My Order History</h1>
        <a href="/dashboard" class="admin-link">&larr; Back to Dashboard</a>
    </div>

    <?php if (empty($orders)): ?>
        <p>You have not placed any orders yet.</p>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <?php
                $status = $order['order_status'];
                $steps = ['Pending Payment', 'Confirmed', 'Processing', 'Completed'];
                $cancelled = in_array($status, ['Cancelled', 'Failed']);
            ?>
            <div class="order-card">
                <div class="order-card-head">
                    <div>
                        <strong><?= htmlspecialchars($order['order_number']) ?></strong><br>
                        <small><?= htmlspecialchars($order['created_at']) ?> • <?= (int)$order['item_count'] ?> item(s)</small>
                    </div>
                    <span class="admin-badge"><?= htmlspecialchars($status) ?></span>
                </div>

                <div class="order-timeline">
                    <?php if ($cancelled): ?>
                        <span class="step active" style="background:#c0392b;"><?= htmlspecialchars($status) ?></span>
                    <?php else: ?>
                        <?php foreach ($steps as $step): ?>
                            <span class="step <?= ($step === $status) ? 'active' : '' ?>"><?= htmlspecialchars($step) ?></span>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="order-card-foot">
                    <strong>Total: RM <?= number_format((float)$order['total_rm'], 2) ?></strong>
                    <a href="/member/receipt?order_id=<?= (int)$order['order_id'] ?>" class="receipt-btn">
                        View Receipt &amp; Email Log
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>