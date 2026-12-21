<?php

declare(strict_types=1);

namespace App\Services;

class RuleValidator
{
    public const FREE_SHIPPING_THRESHOLD_RM = 350.00;
    public const MAX_QTY_PER_SKU = 10;

    // First matching two-digit postcode prefix wins. Also used by the live estimate.
    public const SHIPPING_ZONES = [
        ['from' => 93, 'to' => 98, 'zone' => 'Sarawak', 'rate' => 8.00],
        ['from' => 87, 'to' => 87, 'zone' => 'Labuan', 'rate' => 18.00],
        ['from' => 88, 'to' => 91, 'zone' => 'Sabah', 'rate' => 18.00],
        ['from' => 0, 'to' => 99, 'zone' => 'Peninsular Malaysia', 'rate' => 25.00],
    ];

    /**
     * Calculate shipping cost by Malaysian postcode zone and free-shipping threshold.
     *
     * @return array{zone: string, shipping_rm: float, free_shipping: bool}
     */
    public static function calculateShipping(string $postcode, float $subtotalRm): array
    {
        $postcode = trim($postcode);
        if (!preg_match('/^\d{5}$/', $postcode)) {
            throw new \InvalidArgumentException('Postcode must be exactly 5 digits.');
        }

        $prefix = (int) substr($postcode, 0, 2);
        foreach (self::SHIPPING_ZONES as $region) {
            if ($prefix >= $region['from'] && $prefix <= $region['to']) {
                break;
            }
        }
        $isFree = $subtotalRm > self::FREE_SHIPPING_THRESHOLD_RM;

        return [
            'zone'          => $region['zone'],
            'shipping_rm'   => $isFree ? 0.00 : $region['rate'],
            'free_shipping' => $isFree,
        ];
    }

    /**
     * Validate cart items against zero-stock guard, available stock, and per-SKU quantity cap.
     *
     * @param array<int, array<string, mixed>> $items
     * @return array<int, string>
     */
    public static function validateCartItems(array $items): array
    {
        $errors = [];

        if (empty($items)) {
            $errors[] = 'Your bag is empty. Please add items before checking out.';
            return $errors;
        }

        foreach ($items as $item) {
            $name  = (string) ($item['name'] ?? ('SKU #' . ($item['product_id'] ?? '?')));
            $qty   = (int) ($item['quantity'] ?? 0);
            $stock = (int) ($item['stock_qty'] ?? 0);

            if ($qty < 1) {
                $errors[] = "Quantity for {$name} must be at least 1.";
            }

            if (isset($item['is_available']) && !$item['is_available']) {
                $errors[] = "{$name} is no longer available.";
            } elseif ($stock <= 0) {
                $errors[] = "{$name} is out of stock.";
            } elseif ($qty > $stock) {
                $errors[] = "Insufficient stock for {$name} ({$stock} available).";
            }

            if ($qty > self::MAX_QTY_PER_SKU) {
                $errors[] = "Maximum quantity for {$name} is " . self::MAX_QTY_PER_SKU . ' per order.';
            }
        }

        return $errors;
    }

    /**
     * Validate shipping address fields and allowed payment methods.
     *
     * @param array<string, mixed> $input
     * @return array<int, string>
     */
    public static function validateCheckoutInput(array $input): array
    {
        $errors = [];

        $address  = trim((string) ($input['delivery_address'] ?? ''));
        $postcode = trim((string) ($input['postcode'] ?? ''));
        $city     = trim((string) ($input['city'] ?? ''));
        $state    = trim((string) ($input['state'] ?? ''));
        $payment  = trim((string) ($input['payment_method'] ?? ''));

        if ($address === '' || mb_strlen($address) < 5) {
            $errors[] = 'Delivery address is required and must be at least 5 characters.';
        }
        if (!preg_match('/^\d{5}$/', $postcode)) {
            $errors[] = 'Postcode must be exactly 5 digits.';
        }
        if ($city === '') {
            $errors[] = 'City is required.';
        }
        if ($state === '') {
            $errors[] = 'State is required.';
        }

        if (mb_strlen($address) > 200 || mb_strlen($city) > 80 || mb_strlen($state) > 60) {
            $errors[] = 'Please shorten the address (200 characters), city (80) or state (60).';
        }

        $allowedPayments = ['S Pay Global', 'FPX', 'Dummy Card'];
        if (!in_array($payment, $allowedPayments, true)) {
            $errors[] = 'Invalid payment method.';
        }

        return $errors;
    }

    /**
     * Hook for additional lecturer-announced business rules.
     *
     * @param array<string, mixed> $input
     * @param array<int, array<string, mixed>> $items
     * @return array<int, string>
     */
    public static function validateLecturerRules(array $input, array $items, float $subtotalRm): array
    {
        return [];
    }
}
