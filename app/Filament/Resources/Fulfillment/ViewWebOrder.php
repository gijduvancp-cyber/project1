<?php

namespace App\Filament\Resources\Fulfillment;

use App\Domain\Orders\FulfillOrder;
use App\Enums\OrderPaymentCondition;
use App\Enums\OrderStatus;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class ViewWebOrder extends ViewRecord
{
    protected static string $resource = WebOrderResource::class;

    protected function resolveRecord(int|string $key): Model
    {
        return parent::resolveRecord($key)->load(['delivery', 'customer', 'items.reservations', 'statusHistories.changer', 'payments']);
    }

    protected function getHeaderActions(): array
    {
        $labels = [
            OrderStatus::Confirmed->value => 'Confirm order',
            OrderStatus::Processing->value => 'Start preparing',
            OrderStatus::Shipped->value => 'Mark dispatched',
            OrderStatus::Completed->value => $this->getRecord()->payment_condition === OrderPaymentCondition::Prepaid
                ? 'Confirm delivery' : 'Confirm delivery and cash received',
            OrderStatus::Cancelled->value => 'Cancel order',
        ];

        return array_map(fn (OrderStatus $target) => Action::make($target->name)
            ->label($labels[$target->value])
            ->authorize('manageFulfillment')
            ->requiresConfirmation()
            ->action(function () use ($target): void {
                try {
                    app(FulfillOrder::class)->transition(Filament::auth()->user(), $this->getRecord(), $target);
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();

                    return;
                }

                $this->redirect(WebOrderResource::getUrl('view', ['record' => $this->getRecord()]));
            }), FulfillOrder::targets($this->getRecord()->status));
    }
}
