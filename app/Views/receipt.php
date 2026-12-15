<!-- app/Views/receipt.php -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt - KrafBorneo</title>
    <style>
        body { font-family: 'Georgia', serif; background: #f9f9f9; padding: 20px; }
        .receipt-box { max-width: 600px; margin: auto; padding: 40px; border: 1px solid #dcdcdc; background: #fff; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border-bottom: 1px solid #ddd; padding: 12px 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .total { text-align: right; font-size: 1.2em; margin-top: 20px; font-weight: bold; }
        .btn-print { display: block; width: 100%; padding: 10px; background: #2c3e50; color: white; text-align: center; text-decoration: none; margin-top: 30px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="receipt-box">
        <div class="header">
            <h2>KrafBorneo</h2>
            <p>Sarawak Heritage Craft & Souvenir Online Store</p>
        </div>
        
        <p><strong>Order Number:</strong> <?= htmlspecialchars($order['order_number']) ?></p>
        <p><strong>Date:</strong> <?= htmlspecialchars($order['created_at']) ?></p>
        <p><strong>Status:</strong> <?= htmlspecialchars($order['order_status']) ?></p>
        
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Price (RM)</th>
                    <th>Total (RM)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['product_name']) ?></td>
                    <td><?= htmlspecialchars($item['quantity']) ?></td>
                    <!-- Historical Price Snapshot -->
                    <td><?= number_format($item['unit_price_snapshot'], 2) ?></td>
                    <td><?= number_format($item['line_total_rm'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="total">
            <p>Subtotal: RM <?= number_format($order['subtotal_rm'], 2) ?></p>
            <p>Shipping: RM <?= number_format($order['shipping_rm'], 2) ?></p>
            <p>Total Paid: RM <?= number_format($order['total_rm'], 2) ?></p>
        </div>
        
        <button class="btn-print" onclick="window.print()">Print Receipt</button>
        <?php if (!empty($notifications)): ?>
        <hr style="margin:30px 0;">
        <h4>Email Notification Log</h4>
        <?php foreach ($notifications as $n): ?>
            <div style="border:1px solid #ddd; padding:10px; margin-bottom:10px; font-size:13px;">
                <strong><?= htmlspecialchars($n['subject']) ?></strong><br>
                <small><?= htmlspecialchars($n['sent_at']) ?></small>
                <p><?= nl2br(htmlspecialchars($n['body'])) ?></p>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    </div>
</body>
</html>