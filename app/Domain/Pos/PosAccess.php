<?php

namespace App\Domain\Pos;

use App\Models\User;

final class PosAccess
{
    public static function sell(?User $user): bool
    {
        return $user && $user->is_active && filled($user->getAuthPassword()) && $user->can('pos.sell');
    }

    public static function manage(?User $user): bool
    {
        return $user && $user->is_active && filled($user->getAuthPassword())
            && $user->can('admin.access') && $user->can('finance.manage');
    }

    public static function labels(?User $user): bool
    {
        return self::sell($user) || ($user && $user->is_active && filled($user->getAuthPassword())
            && $user->can('admin.access') && $user->can('products.manage'));
    }
}
