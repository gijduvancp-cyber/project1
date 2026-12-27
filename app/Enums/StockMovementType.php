<?php

declare(strict_types=1);

namespace App\Enums;

enum StockMovementType: int
{
    case Receipt = 1;
    case Sale = 2;
    case Return = 3;
    case Adjustment = 4;
    case WriteOff = 5;
}
