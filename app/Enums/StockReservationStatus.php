<?php

declare(strict_types=1);

namespace App\Enums;

enum StockReservationStatus: int
{
    case Active = 1;
    case Consumed = 2;
    case Released = 3;
    case Expired = 4;
}
