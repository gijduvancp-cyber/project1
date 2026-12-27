<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentTransactionStatus: int
{
    case Pending = 1;
    case Succeeded = 2;
    case Failed = 3;
    case Cancelled = 4;
}
