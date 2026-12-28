<?php

declare(strict_types=1);

namespace App\Enums;

enum CashierSessionStatus: int
{
    case Open = 1;
    case Closed = 2;
}
