<?php

declare(strict_types=1);

namespace App\Enums;

enum ReturnItemCondition: int
{
    case Saleable = 1;
    case Damaged = 2;
}
