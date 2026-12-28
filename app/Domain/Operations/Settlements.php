<?php

namespace App\Domain\Operations;

use App\Enums\OrderPaymentStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Enums\SalesReturnStatus;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Refund;
use App\Models\ReturnItem;
use App\Models\SalesReturn;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Settlements
{
    public static function permits(User $actor): bool
    {
        return $actor->canAccessPanel(Filament::getPanel('admin')) && $actor->can('finance.manage');
    }

    public static function credit(SalesReturn $return): BigDecimal
    {
        $credit = BigDecimal::zero();
        foreach ($return->items()->with('orderItem')->get() as $line) {
            $original = $line->orderItem;
            $prior = (int) ReturnItem::where('order_item_id', $original->id)->where('id', '<', $line->id)
                ->whereHas('salesReturn', fn ($query) => $query->where('status', SalesReturnStatus::Completed))->sum('quantity');
            $net = BigDecimal::of($original->total);
            $credit = $credit->plus($net->multipliedBy($prior + $line->quantity)->dividedBy($original->quantity, 2, RoundingMode::HalfUp)
                ->minus($net->multipliedBy($prior)->dividedBy($original->quantity, 2, RoundingMode::HalfUp))
                ->minus($line->refund_amount));
        }

        return BigDecimal::max('0.00', $credit);
    }

    private function refundLimit(SalesReturn $return): BigDecimal
    {
        $credit = self::credit($return);

        return $return->replacement_order_id ? BigDecimal::max('0.00', $credit->minus($this->replacementValue($return))) : $credit;
    }

    public function refund(User $actor, int $returnId, array $data): void
    {
        abort_unless(self::permits($actor), 403);
        $orderId = SalesReturn::whereKey($returnId)->firstOrFail()->order_id;
        DB::transaction(function () use ($actor, $returnId, $orderId, $data): void {
            [$order, $return] = $this->lockReturn($returnId, $orderId);
            $payment = $order->payments()->where('status', PaymentStatus::Succeeded)->lockForUpdate()->findOrFail($data['payment']);
            $amount = BigDecimal::of($data['amount']);
            $cash = $payment->method === PaymentMethod::Cash;
            $provider = in_array($payment->method, [PaymentMethod::Payme, PaymentMethod::Click], true);
            $existing = Refund::byUuid($data['request_id'])->first();
            if ($existing) {
                if ($existing->return_id !== $return->id || $existing->payment_id !== $payment->id
                    || ! $amount->isEqualTo($existing->amount) || $existing->external_refund_id !== ($data['reference'] ?? null)
                    || $existing->cashier_session_id !== ($cash ? (int) ($data['shift'] ?? 0) : null)) {
                    $this->reject('So‘rov boshqa qaytarimga tegishli.');
                }

                return;
            }

            $counting = [RefundStatus::Pending, RefundStatus::Succeeded];
            $byReturn = $return->refunds()->whereIn('status', $counting)->sum('amount');
            $byPayment = Refund::where('payment_id', $payment->id)->whereIn('status', $counting)->sum('amount');
            if (! $amount->isPositive() || $amount->plus($byReturn)->isGreaterThan($this->refundLimit($return))
                || $amount->plus($byPayment)->isGreaterThan($payment->amount)) {
                $this->reject('Qaytarim qolgan chek yoki qaytarilgan birliklar qiymatidan oshadi.');
            }
            if (! $provider && ! ($data['confirmed'] ?? false)) {
                $this->reject('Amalda berilgan to‘lovni tasdiqlang.');
            }
            if ($payment->method === PaymentMethod::Card && blank($data['reference'] ?? null)) {
                $this->reject('Terminal qaytarim raqamini kiriting.');
            }
            if (! $cash && ! empty($data['shift'])) {
                $this->reject('Faqat naqd qaytarim uchun smena tanlanadi.');
            }
            if (filled($data['reference'] ?? null) && Refund::where('payment_id', $payment->id)->where('external_refund_id', $data['reference'])->exists()) {
                $this->reject('Bu tashqi qaytarim raqami ishlatilgan.');
            }
            $shift = $cash ? Drawer::shift($data['shift'] ?? null) : null;
            if ($shift && Drawer::expected($shift)->isLessThan($amount)) {
                $this->reject('Kassadagi hisoblangan naqd qaytarim uchun yetarli emas.');
            }
            $refund = new Refund;
            $refund->forceFill([
                'uuid' => $data['request_id'], 'return_id' => $return->id, 'order_id' => $order->id, 'payment_id' => $payment->id,
                'cashier_session_id' => $shift?->id, 'amount' => (string) $amount,
                'external_refund_id' => $data['reference'] ?? null, 'status' => $provider ? RefundStatus::Pending : RefundStatus::Succeeded,
                'refunded_at' => $provider ? null : now('UTC'),
            ])->save();
            Audit::record($actor, 'refund.recorded', $refund, after: [
                'return' => $return->id, 'order' => $order->id, 'amount' => (string) $amount,
                'status' => $refund->status->name, 'method' => $payment->method->name, 'shift' => $shift?->id,
            ]);
            if (! $provider) {
                $paid = $order->payments()->where('status', PaymentStatus::Succeeded)->sum('amount');
                $repaid = Refund::where('order_id', $order->id)->where('status', RefundStatus::Succeeded)->sum('amount');
                $order->forceFill(['payment_status' => BigDecimal::of($paid)->isEqualTo($repaid)
                    ? OrderPaymentStatus::Refunded : OrderPaymentStatus::PartiallyRefunded])->save();
            }
        }, 3);
    }

    public function collect(User $actor, int $returnId, array $data): void
    {
        abort_unless(self::permits($actor), 403);
        $orderId = SalesReturn::whereKey($returnId)->firstOrFail()->order_id;
        DB::transaction(function () use ($actor, $returnId, $orderId, $data): void {
            [$order, $return] = $this->lockReturn($returnId, $orderId);
            if (! $return->replacement_order_id || ! in_array($order->payment_status, [OrderPaymentStatus::Paid, OrderPaymentStatus::PartiallyRefunded], true)) {
                $this->reject('Faqat to‘langan buyurtmaning almashtiruvi uchun.');
            }
            $replacement = $return->replacementOrder()->lockForUpdate()->firstOrFail();
            $amount = $this->replacementValue($return)->minus(self::credit($return));
            $method = PaymentMethod::from((int) $data['method']);
            if (! $amount->isPositive() || ! $amount->isEqualTo($data['amount']) || ! ($data['confirmed'] ?? false)) {
                $this->reject('Almashtiruv farqi yoki to‘lov tasdig‘i mos kelmadi.');
            }
            if ($method === PaymentMethod::Card && blank($data['reference'] ?? null)) {
                $this->reject('Terminal to‘lov raqamini kiriting.');
            }
            if ($method === PaymentMethod::Card && ! empty($data['shift'])) {
                $this->reject('Faqat naqd to‘lov uchun smena tanlanadi.');
            }
            $existing = $replacement->payments()->first();
            if ($existing) {
                $record = AuditLog::where('subject_type', $return->getMorphClass())->where('subject_id', $return->id)
                    ->where('action', 'exchange.collected')->first();
                if ($record && $record->new_values['request'] === $data['request_id']
                    && $record->new_values['reference'] === ($data['reference'] ?? null)
                    && $existing->method === $method && $existing->cashier_session_id === ($method === PaymentMethod::Cash ? (int) ($data['shift'] ?? 0) : null)) {
                    return;
                }
                $this->reject('Almashtiruv to‘lovi avval yozilgan.');
            }
            $shift = $method === PaymentMethod::Cash ? Drawer::shift($data['shift'] ?? null) : null;
            $payment = $replacement->payments()->make()->forceFill([
                'uuid' => $data['request_id'], 'method' => $method, 'status' => PaymentStatus::Succeeded,
                'cashier_session_id' => $shift?->id, 'amount' => (string) $amount, 'paid_at' => now('UTC'),
            ]);
            $payment->save();
            Audit::record($actor, 'exchange.collected', $return, after: [
                'request' => $data['request_id'], 'replacement' => $replacement->id, 'payment' => $payment->id,
                'amount' => (string) $amount, 'method' => $method->name, 'reference' => $data['reference'] ?? null,
            ]);
        }, 3);
    }

    private function lockReturn(int $id, int $orderId): array
    {
        $order = Order::lockForUpdate()->findOrFail($orderId);
        $return = SalesReturn::where('order_id', $orderId)->where('status', SalesReturnStatus::Completed)->lockForUpdate()->findOrFail($id);

        return [$order, $return];
    }

    public function replacementValue(SalesReturn $return): BigDecimal
    {
        $record = AuditLog::where('subject_type', $return->getMorphClass())->where('subject_id', $return->id)
            ->where('action', 'exchange.quoted')->first();
        if (! $record) {
            $this->reject('Bu almashtiruv uchun tarixiy narx saqlanmagan.');
        }

        return BigDecimal::of($record->new_values['replacement_value']);
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['settlement' => $message]);
    }
}
