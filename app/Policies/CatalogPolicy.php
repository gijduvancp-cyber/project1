<?php

namespace App\Policies;

use App\Models\ProductImage;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;

class CatalogPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->hasRole('cashier') && $user->canAccessPanel(Filament::getPanel('admin')) && $user->can('products.manage');
    }

    public function view(User $user, Model $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Model $record): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Model $record): bool
    {
        return $record instanceof ProductImage && $this->viewAny($user);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
