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
            OrderStatus::Confirmed->value => 'Buyurtmani tasdiqlash',
            OrderStatus::Processing->value => 'Tayyorlashni boshlash',
            OrderStatus::Shipped->value => 'Jo‘natilgan deb belgilash',
            OrderStatus::Completed->value => $this->getRecord()->payment_condition === OrderPaymentCondition::Prepaid
                ? 'Yetkazilganini tasdiqlash' : 'Yetkazilganini va naqd to‘lovni tasdiqlash',
            OrderStatus::Cancelled->value => 'Buyurtmani bekor qilish',
        ];

        return array_map(fn (OrderStatus $target) => Action::make($target->name)
            ->label($labels[$target->value])
            ->authorize('manageFulfillment')
            ->requiresConfirmation()
            ->modalDescription(match ($target) {
                OrderStatus::Shipped => 'Band qilingan birliklar jismoniy qoldiqdan chiqadi.',
                OrderStatus::Cancelled => 'Band qilingan qoldiq bo‘shatiladi. Jo‘natilgan buyurtma bekor qilinmaydi.',
                OrderStatus::Completed => $this->getRecord()->payment_condition === OrderPaymentCondition::Prepaid
                    ? 'Yetkazib berish yakunlanadi.' : 'Faqat naqd pul amalda qabul qilingach tasdiqlang.',
                default => 'Buyurtma holati va o‘zgarish vaqti tarixga yoziladi.',
            })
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
