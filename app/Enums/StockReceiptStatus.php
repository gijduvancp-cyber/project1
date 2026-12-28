<?php

declare(strict_types=1);

namespace App\Enums;

enum StockReceiptStatus: int
{
    case Draft = 1;
    case Received = 2;
    case Cancelled = 3;
}
