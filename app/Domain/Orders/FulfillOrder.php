<?php

namespace App\Domain\Orders;

use App\Enums\DeliveryStatus;
use App\Enums\OrderPaymentCondition;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\SalesReturnStatus;
use App\Enums\StockMovementType;
use App\Enums\StockReservationStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\ReturnItem;
use App\Models\StockMovement;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class FulfillOrder
{
    public static function targets(OrderStatus $status): array
    {
        return match ($status) {
            OrderStatus::Pending => [OrderStatus::Confirmed, OrderStatus::Cancelled],
            OrderStatus::Confirmed => [OrderStatus::Processing, OrderStatus::Cancelled],
            OrderStatus::Processing => [OrderStatus::Shipped, OrderStatus::Cancelled],
            OrderStatus::Shipped => [OrderStatus::Completed],
            default => [],
        };
    }

    public static function cashDue(Order $order): BigDecimal
    {
        if ($order->payment_condition === OrderPaymentCondition::Prepaid) {
            return BigDecimal::zero()->toScale(2);
        }

        $credit = ReturnItem::where('order_id', $order->id)
            ->whereHas('salesReturn', fn ($query) => $query->where('status', SalesReturnStatus::Completed))
            ->sum('refund_amount');

        return BigDecimal::of($order->total)->minus($credit);
    }

    public function transition(User $actor, Order $record, OrderStatus $target): void
    {
        DB::transaction(function () use ($actor, $record, $target): void {
            $order = Order::query()->lockForUpdate()->findOrFail($record->id);
            Gate::forUser($actor)->authorize('manageFulfillment', $order);
            $previous = $order->status;

            if (! in_array($target, self::targets($previous), true)) {
                $this->reject('Bu amal endi mavjud emas. Buyurtma sahifasini yangilang.');
            }

            $prepaid = $order->payment_condition === OrderPaymentCondition::Prepaid;
            if ($prepaid) {
                $paid = $order->payment_status === OrderPaymentStatus::Paid;
                if ($target === OrderStatus::Cancelled ? $paid : ! $paid) {
                    $this->reject('Joriy onlayn to‘lov holatida bu amal mavjud emas.');
                }
                if ($target === OrderStatus::Cancelled && $order->payments()->pending()->whereHas('transactions')->exists()
                    && $order->items()->whereHas('reservations', fn ($query) => $query->active())->exists()) {
                    $this->reject('Onlayn to‘lov kutilmoqda. Bekor qilishdan oldin provayder bilan tekshiring.');
                }
                if ($target === OrderStatus::Cancelled) {
                    $order->payments()->pending()->update(['status' => PaymentStatus::Cancelled]);
                }
            }

            $delivery = $order->delivery()->lockForUpdate()->first();
            if (! $delivery) {
                $this->reject('Buyurtmada yetkazib berish ma’lumotlari yo‘q.');
            }

            if ($target !== OrderStatus::Completed) {
                $items = $order->items()->orderBy('product_variant_id')->orderBy('id')->get();
                if ($items->isEmpty() && $target !== OrderStatus::Cancelled) {
                    $this->reject('Buyurtmada mahsulotlar yo‘q.');
                }
                foreach ($items as $item) {
                    $this->transitionStock($actor, $item, $target);
                }
            }

            $now = now('UTC');
            $delivery->status = match ($target) {
                OrderStatus::Confirmed => DeliveryStatus::Pending,
                OrderStatus::Processing => DeliveryStatus::Preparing,
                OrderStatus::Shipped => DeliveryStatus::Dispatched,
                OrderStatus::Completed => DeliveryStatus::Delivered,
                OrderStatus::Cancelled => DeliveryStatus::Cancelled,
                default => throw new \LogicException('Unsupported fulfillment status.'),
            };
            if ($target === OrderStatus::Completed) {
                $delivery->delivered_at = $now;
                $order->payment_status = OrderPaymentStatus::Paid;

                $returns = ReturnItem::where('order_id', $order->id)
                    ->whereHas('salesReturn', fn ($query) => $query->where('status', SalesReturnStatus::Completed))->get();
                $due = self::cashDue($order);
                if (! $prepaid && $due->isGreaterThan(0)) {
                    (new Payment)->forceFill([
                        'order_id' => $order->id,
                        'method' => PaymentMethod::Cash,
                        'amount' => (string) $due,
                        'status' => PaymentStatus::Succeeded,
                        'paid_at' => $now,
                    ])->save();
                }
                if ($returns->isNotEmpty()) {
                    $target = $returns->sum('quantity') === (int) $order->items()->sum('quantity')
                        ? OrderStatus::Returned : OrderStatus::PartiallyReturned;
                }
            } elseif ($target === OrderStatus::Cancelled) {
                $order->payment_status = OrderPaymentStatus::Unpaid;
            } elseif ($target === OrderStatus::Shipped) {
                $order->sold_at = $now;
            }

            $delivery->save();
            $order->status = $target;
            $order->save();
            $order->statusHistories()->create([
                'old_status' => $previous,
                'new_status' => $target,
                'changed_by' => $actor->id,
            ]);
        }, 3);
    }

    private function transitionStock(User $actor, OrderItem $item, OrderStatus $target): void
    {
        $variant = ProductVariant::query()->lockForUpdate()->findOrFail($item->product_variant_id);
        $inventory = $variant->inventory()->lockForUpdate()->first();
        $reservations = $item->reservations()->where('status', StockReservationStatus::Active)->lockForUpdate()->get();
        $quantity = $reservations->sum('quantity');
        $now = now('UTC');

        if ($target !== OrderStatus::Cancelled && (
            $quantity !== $item->quantity || $reservations->contains(fn ($reservation) => $reservation->expires_at <= $now)
        )) {
            $this->reject('Qoldiq band qilinmagan yoki band muddati tugagan. Buyurtmani bekor qiling va mijozdan qayta buyurtma berishini so‘rang.');
        }

        if (! in_array($target, [OrderStatus::Cancelled, OrderStatus::Shipped], true) || $quantity === 0) {
            return;
        }

        if (! $inventory || $inventory->reserved_quantity < $quantity) {
            $this->reject('Qoldiq va band qilingan birliklarni solishtirish kerak.');
        }

        $inventory->reserved_quantity -= $quantity;
        if ($target === OrderStatus::Shipped) {
            $inventory->quantity -= $quantity;
            $item->unit_cost = $inventory->average_cost;
            $item->save();

            $movement = new StockMovement;
            $movement->reference()->associate($item);
            $movement->forceFill([
                'product_variant_id' => $variant->id,
                'type' => StockMovementType::Sale,
                'quantity_change' => -$quantity,
                'unit_cost' => $item->unit_cost,
                'user_id' => $actor->id,
                'occurred_at' => $now,
            ])->save();
        }
        $inventory->save();

        foreach ($reservations as $reservation) {
            $reservation->forceFill([
                'released_at' => $now,
                'status' => match (true) {
                    $target === OrderStatus::Shipped => StockReservationStatus::Consumed,
                    $reservation->expires_at <= $now => StockReservationStatus::Expired,
                    default => StockReservationStatus::Released,
                },
            ])->save();
        }
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['status' => $message]);
    }
}
