<?php

declare(strict_types=1);

namespace App\Domain\Payments;

use App\Enums\OrderPaymentCondition;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PaymentProvider;
use App\Enums\PaymentTransactionStatus;
use App\Enums\StockReservationStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\ProductVariant;
use Brick\Math\BigDecimal;

final class PaymentOrder
{
    public static function eligible(Order $order, PaymentMethod $method): ?Payment
    {
        if ($order->source !== OrderSource::Website || $order->payment_condition !== OrderPaymentCondition::Prepaid ||
            $order->payment_status !== OrderPaymentStatus::Pending ||
            ! in_array($order->status, [OrderStatus::Pending, OrderStatus::Confirmed, OrderStatus::Processing], true) ||
            BigDecimal::of($order->total)->isLessThanOrEqualTo(0)) {
            return null;
        }

        $payment = $order->payments()->where('method', $method)->where('status', PaymentStatus::Pending)->lockForUpdate()->first();
        if (! $payment || $payment->status !== PaymentStatus::Pending || $payment->amount !== $order->total) {
            return null;
        }

        if (! $order->items()->exists() || $order->items()->whereDoesntHave('reservations', fn ($query) =>
            $query->where('status', StockReservationStatus::Active)->where('expires_at', '>', now('UTC')))->exists()) {
            return null;
        }

        return $payment;
    }

    public static function enabled(string $provider): bool
    {
        return match ($provider) {
            'payme' => filled(config('payments.payme.merchant_id')) && filled(config('payments.payme.key')),
            'click' => filled(config('payments.click.merchant_id')) && filled(config('payments.click.service_id'))
                && filled(config('payments.click.secret_key')) && filled(config('payments.click.callback_ips')),
            default => false,
        };
    }

    public static function prepare(Order $order, PaymentMethod $method, PaymentProvider $provider, string $external, array $metadata): ?PaymentTransaction
    {
        $payment = self::eligible($order, $method);
        if (! $payment || $payment->transactions()->exists()) {
            return null;
        }

        $transaction = $payment->transactions()->make(['provider' => $provider, 'external_transaction_id' => $external]);
        $transaction->forceFill(['status' => PaymentTransactionStatus::Pending])->save();
        $transaction->forceFill(['metadata' => $metadata + [
            'create_time' => now()->getTimestampMs(), 'transaction' => (string) $transaction->id,
            'state' => 1, 'perform_time' => 0, 'cancel_time' => 0, 'reason' => null,
        ]])->save();

        return $transaction;
    }

    public static function lock(PaymentTransaction $transaction): array
    {
        $payment = $transaction->payment()->firstOrFail();
        $order = Order::lockForUpdate()->findOrFail($payment->order_id);

        return [$order, Payment::lockForUpdate()->findOrFail($payment->id), PaymentTransaction::lockForUpdate()->findOrFail($transaction->id)];
    }

    public static function settle(Order $order, Payment $payment, PaymentTransaction $transaction): bool
    {
        if (self::eligible($order, $payment->method)?->id !== $payment->id) {
            return false;
        }

        $held = collect();
        foreach ($order->items()->orderBy('product_variant_id')->orderBy('id')->get() as $item) {
            ProductVariant::lockForUpdate()->findOrFail($item->product_variant_id);
            $reservations = $item->reservations()->where('status', StockReservationStatus::Active)->lockForUpdate()->get();
            if ($reservations->sum('quantity') !== $item->quantity || $reservations->contains(
                fn ($reservation) => $reservation->expires_at <= now('UTC')
            )) {
                return false;
            }
            $held = $held->concat($reservations);
        }

        foreach ($held as $reservation) {
            $reservation->forceFill(['expires_at' => '9999-01-01 00:00:00'])->save();
        }
        $transaction->forceFill(['status' => PaymentTransactionStatus::Succeeded, 'metadata' => array_replace(
            $transaction->metadata, ['state' => 2, 'perform_time' => now()->getTimestampMs()]
        )])->save();
        $payment->forceFill(['status' => PaymentStatus::Succeeded, 'paid_at' => now('UTC')])->save();
        $order->forceFill(['payment_status' => OrderPaymentStatus::Paid])->save();

        return true;
    }

    public static function close(Order $order, Payment $payment, PaymentTransaction $transaction, int $reason, bool $failed = false): void
    {
        $transaction->forceFill(['status' => $failed ? PaymentTransactionStatus::Failed : PaymentTransactionStatus::Cancelled,
            'metadata' => array_replace($transaction->metadata, ['state' => -1, 'cancel_time' => now()->getTimestampMs(), 'reason' => $reason]),
        ])->save();
        $payment->forceFill(['status' => $failed ? PaymentStatus::Failed : PaymentStatus::Cancelled])->save();
        if ($order->payment_status === OrderPaymentStatus::Pending) {
            $order->forceFill(['payment_status' => OrderPaymentStatus::Unpaid])->save();
        }
    }

    public static function minorUnits(string $amount): string
    {
        return (string) BigDecimal::of($amount)->multipliedBy(100)->toScale(0);
    }
}
