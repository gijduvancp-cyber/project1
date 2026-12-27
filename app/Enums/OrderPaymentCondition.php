<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderPaymentCondition: int
{
    case Prepaid = 1;
    case CashOnDelivery = 2;
    case InStore = 3;
}
