<?php

declare(strict_types=1);

namespace App\Enums;

enum DeliveryStatus: int
{
    case Pending = 1;
    case Preparing = 2;
    case Dispatched = 3;
    case Delivered = 4;
    case Cancelled = 5;
}
