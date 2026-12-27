<?php

declare(strict_types=1);

namespace App\Enums;

enum SettingType: int
{
    case String = 1;
    case Integer = 2;
    case Decimal = 3;
    case Json = 4;
    case Boolean = 5;
}
