<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Services\RuleValidator;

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

$paymentMeta = [
    'FPX' => [
        'label' => 'FPX Online Banking (Simulated)',
        'desc'  => 'Redirects to a simulated Malaysian bank portal for instant verification.',
    ],
    'S Pay Global' => [
        'label' => 'S Pay Global (Sarawak Pay Simulated)',
        'desc'  => 'Simulated e-wallet checkout for Sarawak craft orders.',
    ],
    'Dummy Card' => [
        'label' => 'Dummy Card (Test Sandbox)',
        'desc'  => 'Simulated card authorization for grading & transaction testing.',
    ],
];

if (!isset($paymentMeta[$paymentValue])) {
    $paymentValue = 'FPX';
}
?>
    <div class="checkout-page container page-shell">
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
                <div class="table-wrap">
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
                </div>

                <div class="totals">
                    <p>Subtotal: <strong>RM <?= number_format($subtotalRm, 2) ?></strong></p>

                    <div id="shipping-estimate" aria-live="polite"
                         data-subtotal="<?= e($subtotalRm) ?>"
                         data-free-above="<?= e(RuleValidator::FREE_SHIPPING_THRESHOLD_RM) ?>"
                         data-zones="<?= e(json_encode(RuleValidator::SHIPPING_ZONES)) ?>">
                        <p data-shipping-hint <?= $shipping !== null ? 'hidden' : '' ?>>Enter a five-digit postcode to estimate delivery.</p>
                        <div data-shipping-values <?= $shipping === null ? 'hidden' : '' ?>>
                            <p>Shipping (<span data-zone><?= e($shipping['zone'] ?? '') ?></span>):
                                <strong data-rate><?= ($shipping['free_shipping'] ?? false) ? 'FREE' : 'RM ' . number_format($shippingRm, 2) ?></strong>
                            </p>
                            <p>Estimated Total: <strong data-total>RM <?= number_format($totalRm, 2) ?></strong></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <section class="checkout-form-section">
            <h2>Delivery &amp; Payment</h2>

            <form method="POST" action="/checkout" id="checkout-form" class="account-form">
                <?= Csrf::field() ?>

                <div class="field">
                    <label for="delivery_address">Delivery Address</label>
                    <textarea id="delivery_address" name="delivery_address" rows="3" minlength="5" maxlength="200" required><?= $e((string) $addressValue) ?></textarea>
                </div>

                <div class="field">
                    <label for="postcode">Postcode</label>
                    <input id="postcode" name="postcode" type="text" maxlength="5" pattern="\d{5}" value="<?= $e((string) $postcodeValue) ?>" required>
                </div>

                <div class="field">
                    <label for="city">City</label>
                    <input id="city" name="city" maxlength="80" type="text" value="<?= $e((string) $cityValue) ?>" required>
                </div>

                <div class="field">
                    <label for="state">State</label>
                    <input id="state" name="state" maxlength="60" type="text" value="<?= $e((string) $stateValue) ?>" required>
                </div>

                <fieldset>
                    <legend>Dummy Payment Gateway Simulation</legend>
                    <div class="payment-cards">
                        <?php foreach ($paymentMeta as $method => $meta): ?>
                            <label class="payment-card">
                                <input
                                    type="radio"
                                    name="payment_method"
                                    value="<?= $e($method) ?>"
                                    <?= $paymentValue === $method ? 'checked' : '' ?>
                                    required
                                >
                                <span>
                                    <strong><?= $e($meta['label']) ?></strong><br>
                                    <small><?= $e($meta['desc']) ?></small>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="payment-sim-box" id="payment-sim-status" aria-live="polite">
                        Simulated Gateway Status: Ready for <strong id="payment-sim-method"><?= $e($paymentValue) ?></strong> sandbox confirmation.
                    </div>
                </fieldset>

                <button type="submit" id="checkout-submit" <?= empty($items) ? 'disabled' : '' ?>>
                    Simulate Payment &amp; Place Order
                </button>
            </form>
        </section>
    </div>
    <script src="<?= asset('/assets/js/checkout.js') ?>" defer></script>
