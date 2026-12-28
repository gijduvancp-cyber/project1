<?php

namespace App\Policies;

use App\Enums\OrderPaymentCondition;
use App\Enums\OrderSource;
use App\Models\Order;
use App\Models\User;
use Filament\Facades\Filament;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->create($user);
    }

    public function view(User $user, Order $order): bool
    {
        return $order->source === OrderSource::Pos && $this->create($user);
    }

    public function create(User $user): bool
    {
        return $user->canAccessPanel(Filament::getPanel('admin')) && $user->can('pos.sell');
    }

    public function viewFulfillment(User $user): bool
    {
        return $user->canAccessPanel(Filament::getPanel('admin')) && $user->can('orders.manage');
    }

    public function manageFulfillment(User $user, Order $order): bool
    {
        return $this->viewFulfillment($user) && $order->source === OrderSource::Website
            && in_array($order->payment_condition, [OrderPaymentCondition::CashOnDelivery, OrderPaymentCondition::Prepaid], true);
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
