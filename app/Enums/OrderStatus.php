<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderStatus: int
{
    case Pending = 1;
    case Confirmed = 2;
    case Processing = 3;
    case Shipped = 4;
    case Completed = 5;
    case Cancelled = 6;
    case PartiallyReturned = 7;
    case Returned = 8;
}
