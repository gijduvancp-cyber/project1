<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentProvider: int
{
    case Payme = 1;
    case Click = 2;
}
