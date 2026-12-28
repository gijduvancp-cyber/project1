<?php

namespace App\Domain\Orders;

use App\Enums\ProductDiscountType;
use App\Models\ProductDiscount;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

final class OrderPricing
{
    /** SQL projection of the single-unit price for indexed catalog paging and filtering. */
    public static function unitPriceSql(string $base, string $discount): string
    {
        $percentage = ProductDiscountType::Percentage->value;
        $fixed = ProductDiscountType::FixedAmount->value;

        return "($base - CASE $discount.type
            WHEN $percentage THEN ROUND($base * $discount.value / 100, 2)
            WHEN $fixed THEN LEAST($base, $discount.value)
            ELSE 0 END)";
    }

    public static function discount(BigDecimal $price, int $quantity, ?ProductDiscount $discount): BigDecimal
    {
        return match ($discount?->type) {
            ProductDiscountType::Percentage => $price->multipliedBy($quantity)->multipliedBy($discount->value)
                ->dividedBy(100, 2, RoundingMode::HalfUp),
            ProductDiscountType::FixedAmount => BigDecimal::min($price, $discount->value)->multipliedBy($quantity),
            default => BigDecimal::zero(),
        };
    }
}
