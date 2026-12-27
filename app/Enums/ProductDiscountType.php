<?php

declare(strict_types=1);

namespace App\Enums;

enum ProductDiscountType: int
{
    case Percentage = 1;
    case FixedAmount = 2;
}
