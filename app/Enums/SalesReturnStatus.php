<?php

declare(strict_types=1);

namespace App\Enums;

enum SalesReturnStatus: int
{
    case Pending = 1;
    case Completed = 2;
    case Cancelled = 3;
}
