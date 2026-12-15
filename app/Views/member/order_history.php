<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Orders - KrafBorneo</title>
    <style>
        body { font-family: Georgia, serif; background: #f7f4ef; padding: 20px; }
        .container { max-width: 900px; margin: auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .order-card { border: 1px solid #ddd; border-radius: 8px; padding: 16px; margin-bottom: 16px; }
        .order-header { display: flex; justify-content: space-between; align-items: center; }
        .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; color: #fff; font-weight: bold; }
        .status-Pending { background: #e67e22; }
        .status-Confirmed { background: #2980b9; }
        .status-Processing { background: #8e44ad; }
        .status-Completed { background: #27ae60; }
        .status-Cancelled { background: #c0392b; }
        .status-Failed { background: #7f8c8d; }
        .timeline { display: flex; gap: 8px; margin-top: 12px; font-size: 12px; }
        .step { padding: 4px 8px; border-radius: 4px; background: #eee; }
        .step.active { background: #2c3e50; color: #fff; }
        .btn { display: inline-block; padding: 6px 12px; background: #2c3e50; color: #fff; text-decoration: none; border-radius: 4px; font-size: 13px; }
    </style>
</head>
<body>
<div class="container">
    <h2>My Order History</h2>
    <p><a href="/dashboard" class="btn">&larr; Back to Dashboard</a></p>

    <?php if (empty($orders)): ?>
        <p>You have not placed any orders yet.</p>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <?php
                $status = $order['order_status'];
                $firstWord = explode(' ', $status)[0];
                $steps = ['Pending Payment', 'Confirmed', 'Processing', 'Completed'];
                $cancelled = in_array($status, ['Cancelled', 'Failed']);
            ?>
            <div class="order-card">
                <div class="order-header">
                    <div>
                        <strong><?= htmlspecialchars($order['order_number']) ?></strong><br>
                        <small><?= htmlspecialchars($order['created_at']) ?> • <?= (int)$order['item_count'] ?> item(s)</small>
                    </div>
                    <div>
                        <span class="status-badge status-<?= htmlspecialchars($firstWord) ?>">
                            <?= htmlspecialchars($status) ?>
                        </span>
                    </div>
                </div>

                <div class="timeline">
                    <?php if ($cancelled): ?>
                        <span class="step active" style="background:#c0392b;"><?= htmlspecialchars($status) ?></span>
                    <?php else: ?>
                        <?php foreach ($steps as $step): ?>
                            <span class="step <?= ($step === $status) ? 'active' : '' ?>">
                                <?= htmlspecialchars($step) ?>
                            </span>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <p style="margin-top: 12px;">
                    <strong>Total: RM <?= number_format($order['total_rm'], 2) ?></strong><br>
                    <a class="btn" style="margin-top:6px;" href="/member/receipt?order_id=<?= (int)$order['order_id'] ?>">
                        View Receipt & Email Log
                    </a>
                </p>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
</body>
</html>