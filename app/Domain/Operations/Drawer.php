<?php

namespace App\Domain\Operations;

use App\Enums\CashMovementType;
use App\Enums\OrderSource;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Models\CashierSession;
use Brick\Math\BigDecimal;
use Illuminate\Validation\ValidationException;

final class Drawer
{
    public static function shift(mixed $id): CashierSession
    {
        $shift = $id ? CashierSession::open()->lockForUpdate()->find($id) : null;
        if (! $shift) {
            throw ValidationException::withMessages(['shift' => 'Ochiq kassir smenasini tanlang.']);
        }

        return $shift;
    }

    public static function expected(CashierSession $shift): BigDecimal
    {
        // Locking reads also avoid an older MySQL repeatable-read snapshot in payout transactions.
        $payments = $shift->payments()->where('method', PaymentMethod::Cash)->where('status', PaymentStatus::Succeeded)
            ->whereHas('order', fn ($query) => $query
                ->where(fn ($sales) => $sales->where('source', OrderSource::Pos)->where('cashier_session_id', $shift->id))
                ->orWhereHas('replacementFor'))->lockForUpdate()->pluck('amount');
        $refunds = $shift->refunds()->where('status', RefundStatus::Succeeded)
            ->whereHas('payment', fn ($query) => $query->where('method', PaymentMethod::Cash))->lockForUpdate()->pluck('amount');
        $expenses = $shift->expenses()->lockForUpdate()->pluck('amount');
        $total = BigDecimal::of($shift->opening_cash);
        foreach ($payments as $amount) {
            $total = $total->plus($amount);
        }
        foreach ($refunds->concat($expenses) as $amount) {
            $total = $total->minus($amount);
        }
        foreach ($shift->cashMovements()->lockForUpdate()->get(['id', 'type', 'amount']) as $movement) {
            $total = $movement->type === CashMovementType::AdjustmentIn ? $total->plus($movement->amount) : $total->minus($movement->amount);
        }

        return $total;
    }
}
