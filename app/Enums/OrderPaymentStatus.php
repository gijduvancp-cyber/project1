<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderPaymentStatus: int
{
    case Unpaid = 0;
    case Pending = 1;
    case Partial = 2;
    case Paid = 3;
    case PartiallyRefunded = 4;
    case Refunded = 5;
}
