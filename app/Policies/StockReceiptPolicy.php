<?php

namespace App\Policies;

use App\Models\User;
use Filament\Facades\Filament;

class StockReceiptPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->hasRole('cashier') && $user->canAccessPanel(Filament::getPanel('admin')) && $user->can('inventory.manage');
    }

    public function view(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(): bool
    {
        return false;
    }

    public function delete(): bool
    {
        return false;
    }

    public function deleteAny(): bool
    {
        return false;
    }
}
