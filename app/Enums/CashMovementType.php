<?php

declare(strict_types=1);

namespace App\Enums;

enum CashMovementType: int
{
    case AdjustmentIn = 1;
    case AdjustmentOut = 2;
}
