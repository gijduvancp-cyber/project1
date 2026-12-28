<?php

declare(strict_types=1);

namespace App\Enums;

enum PosSyncOperationType: int
{
    case Sale = 1;
    case SessionOpen = 2;
    case SessionClose = 3;
    case CashAdjustment = 4;
}
