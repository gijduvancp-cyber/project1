<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderSource: int
{
    case Website = 1;
    case Admin = 2;
    case Pos = 3;
}
