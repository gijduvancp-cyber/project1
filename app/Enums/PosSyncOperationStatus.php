<?php

declare(strict_types=1);

namespace App\Enums;

enum PosSyncOperationStatus: int
{
    case Pending = 1;
    case Applied = 2;
    case Rejected = 3;
}
