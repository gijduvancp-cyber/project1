<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentMethod: int
{
    case Cash = 1;
    case Card = 2;
    case Payme = 3;
    case Click = 4;
}
