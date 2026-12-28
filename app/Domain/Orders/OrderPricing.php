<?php

namespace App\Domain\Orders;

use App\Enums\ProductDiscountType;
use App\Models\ProductDiscount;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

final class OrderPricing
{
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
