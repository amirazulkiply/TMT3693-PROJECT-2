<?php

declare(strict_types=1);

namespace App\Services;

class RuleValidator
{
    public const FREE_SHIPPING_THRESHOLD_RM = 350.00;
    public const MAX_QTY_PER_SKU = 10;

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
        if ($prefix >= 93 && $prefix <= 98) {
            $zone = 'Sarawak';
            $rate = 10.00;
        } elseif ($prefix >= 88 && $prefix <= 91) {
            $zone = 'Sabah';
            $rate = 15.00;
        } elseif ($prefix === 87) {
            $zone = 'Labuan';
            $rate = 15.00;
        } else {
            $zone = 'Peninsular Malaysia';
            $rate = 18.00;
        }

        // Semak ikut rubrik/UI: tukar ke >= jika RM350 tepat patut dapat free shipping
        $isFree = $subtotalRm >= self::FREE_SHIPPING_THRESHOLD_RM;

        return [
            'zone'          => $zone,
            'shipping_rm'   => $isFree ? 0.00 : $rate,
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

            if ($stock <= 0) {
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
