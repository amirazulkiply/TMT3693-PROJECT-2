<?php

declare(strict_types=1);

/** @var string $title */
/** @var array<string, mixed> $user */
/** @var array<int, array<string, mixed>> $items */
/** @var float $subtotalRm */
/** @var array{zone: string, shipping_rm: float, free_shipping: bool}|null $shipping */
/** @var array<int, string> $errors */
/** @var array<string, string> $old */

$e = static fn(?string $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$addressValue  = $old['delivery_address'] ?? ($user['address'] ?? '');
$postcodeValue = $old['postcode'] ?? ($user['postcode'] ?? '');
$cityValue     = $old['city'] ?? ($user['city'] ?? '');
$stateValue    = $old['state'] ?? ($user['state'] ?? '');
$paymentValue  = $old['payment_method'] ?? 'FPX';

$shippingRm = $shipping !== null ? (float) $shipping['shipping_rm'] : 0.0;
$totalRm    = round($subtotalRm + $shippingRm, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($title ?? 'Checkout | KrafBorneo') ?></title>
</head>
<body>
    <main class="checkout-page">
        <h1>Checkout</h1>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= $e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <section class="checkout-summary">
            <h2>Order Summary</h2>

            <?php if (empty($items)): ?>
                <p>Your bag is empty. Please add items before checking out.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Qty</th>
                            <th>Unit Price (RM)</th>
                            <th>Line Total (RM)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <?php
                            $qty       = (int) ($item['quantity'] ?? 0);
                            $unitPrice = (float) ($item['unit_price'] ?? 0.0);
                            $lineTotal = round($unitPrice * $qty, 2);
                            ?>
                            <tr>
                                <td><?= $e((string) ($item['name'] ?? 'Item')) ?></td>
                                <td><?= $qty ?></td>
                                <td><?= number_format($unitPrice, 2) ?></td>
                                <td><?= number_format($lineTotal, 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="totals">
                    <p>Subtotal: <strong>RM <?= number_format($subtotalRm, 2) ?></strong></p>

                    <?php if ($shipping !== null): ?>
                        <p>
                            Shipping (<?= $e($shipping['zone']) ?>):
                            <?php if ($shipping['free_shipping']): ?>
                                <strong>FREE</strong>
                            <?php else: ?>
                                <strong>RM <?= number_format($shippingRm, 2) ?></strong>
                            <?php endif; ?>
                        </p>
                        <p>Estimated Total: <strong>RM <?= number_format($totalRm, 2) ?></strong></p>
                    <?php else: ?>
                        <p>Shipping: Calculated after entering a valid 5-digit postcode (Free shipping at RM 350.00+).</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="checkout-form-section">
            <h2>Delivery &amp; Payment</h2>

            <form method="POST" action="/checkout" id="checkout-form">
                <?php if (!empty($_SESSION['csrf_token'])): ?>
                    <input type="hidden" name="csrf_token" value="<?= $e((string) $_SESSION['csrf_token']) ?>">
                <?php endif; ?>

                <div>
                    <label for="delivery_address">Delivery Address</label>
                    <textarea id="delivery_address" name="delivery_address" rows="3" required><?= $e((string) $addressValue) ?></textarea>
                </div>

                <div>
                    <label for="postcode">Postcode</label>
                    <input id="postcode" name="postcode" type="text" maxlength="5" pattern="\d{5}" value="<?= $e((string) $postcodeValue) ?>" required>
                </div>

                <div>
                    <label for="city">City</label>
                    <input id="city" name="city" type="text" value="<?= $e((string) $cityValue) ?>" required>
                </div>

                <div>
                    <label for="state">State</label>
                    <input id="state" name="state" type="text" value="<?= $e((string) $stateValue) ?>" required>
                </div>

                <div>
                    <label for="payment_method">Payment Method</label>
                    <select id="payment_method" name="payment_method" required>
                        <?php foreach (['FPX', 'S Pay Global', 'Dummy Card'] as $method): ?>
                            <option value="<?= $e($method) ?>" <?= $paymentValue === $method ? 'selected' : '' ?>>
                                <?= $e($method) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" id="checkout-submit" <?= empty($items) ? 'disabled' : '' ?>>
                    Place Order
                </button>
            </form>
        </section>
    </main>

    <script>
        (function () {
            const form = document.getElementById('checkout-form');
            const btn = document.getElementById('checkout-submit');
            if (!form || !btn) return;
            form.addEventListener('submit', function () {
                btn.disabled = true;
            });
        })();
    </script>
</body>
</html>
