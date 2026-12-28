<?php

namespace App\Domain\Pos\Offline;

use App\Domain\Orders\OrderPricing;
use App\Domain\Pos\PosAccess;
use App\Enums\CashierSessionStatus;
use App\Enums\OfflineAllocationStatus;
use App\Enums\OrderPaymentCondition;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PosSyncOperationStatus;
use App\Enums\PosSyncOperationType;
use App\Enums\StockMovementType;
use App\Models\CashierSession;
use App\Models\OfflineAllocation;
use App\Models\Order;
use App\Models\PosSyncOperation;
use App\Models\ProductDiscount;
use App\Models\ProductVariant;
use App\Models\User;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class SynchronizeSale
{
    public function run(User $actor, string $secret, array $data): array
    {
        abort_unless(PosAccess::sell($actor), 403);
        $lines = collect($data['items'])->map(fn ($line) => [(int) $line['id'], (int) $line['quantity']])->sortBy(0)->values()->all();
        $payload = [(int) $data['device'], (int) $data['shift'], strtolower($data['uuid']), (int) $data['sequence'],
            (int) $data['occurred'], $data['total'], $lines];
        $hash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
        abort_unless(hash_equals($hash, $data['hash']), 422, 'So‘rov nazorat qiymati mos kelmadi.');

        try {
            return DB::transaction(function () use ($actor, $secret, $payload, $hash): array {
                [$deviceId, $shiftId, $uuid, $sequence, $occurred] = $payload;
                $device = Pairing::activeDevice($deviceId);
                $shift = CashierSession::where('pos_device_id', $deviceId)->where('cashier_id', $actor->id)->lockForUpdate()->findOrFail($shiftId);
                $lease = DeviceState::get('lease.'.$deviceId);
                Pairing::verify($lease, $actor, $shiftId, $secret);

                $prior = PosSyncOperation::byUuid($uuid)->first();
                if ($prior) {
                    abort_unless($prior->pos_device_id === $deviceId && hash_equals($prior->payload_hash, hex2bin($hash)), 409, 'UUID boshqa so‘rovga tegishli.');

                    return $this->result($prior);
                }
                if ($sequence !== $device->last_sync_cursor + 1) {
                    abort(409, 'Navbatdagi raqam: '.($device->last_sync_cursor + 1));
                }

                $time = CarbonImmutable::createFromTimestampUTC($occurred);
                $operation = $device->syncOperations()->make()->forceFill([
                    'uuid' => $uuid, 'sequence_number' => $sequence, 'payload' => $payload,
                    'payload_hash' => hex2bin($hash), 'operation_type' => PosSyncOperationType::Sale,
                    'status' => PosSyncOperationStatus::Pending, 'occurred_at' => $time,
                ]);
                $operation->save();
                try {
                    DB::transaction(function () use ($actor, $shift, $operation, $lease, $time, $payload): void {
                        if ($shift->status !== CashierSessionStatus::Open || $time->timestamp < $lease['issued']
                            || $time->timestamp >= $lease['expires'] || $time->isAfter(now('UTC')->addMinutes(5))) {
                            $this->reject('Smena yoki oflayn muddat mos emas.');
                        }
                        if (array_diff(array_column($payload[6], 0), $lease['allocations'] ?? [])) {
                            $this->reject('Ajratma ushbu oflayn katalogga kiritilmagan.');
                        }
                        $this->post($actor, $shift, $operation, $time, $payload[5], $payload[6]);
                    });
                    $operation->status = PosSyncOperationStatus::Applied;
                } catch (ValidationException $e) {
                    $operation->status = PosSyncOperationStatus::Rejected;
                    $operation->error_message = $e->getMessage();
                }
                $operation->synced_at = now('UTC');
                $operation->save();
                $device->forceFill(['last_sync_cursor' => $sequence, 'last_synced_at' => now('UTC')])->save();

                return $this->result($operation);
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            if (! str_contains($e->getMessage(), 'uq_pos_sync_uuid')) {
                throw $e;
            }

            abort(409, 'UUID boshqa so‘rovga tegishli.');
        }
    }

    private function post(User $actor, CashierSession $shift, PosSyncOperation $operation, CarbonImmutable $time, string $expected, array $items): void
    {
        $allocations = OfflineAllocation::where('pos_device_id', $shift->pos_device_id)->whereKey(array_column($items, 0))->get()->keyBy('id');
        $prepared = [];
        $subtotal = BigDecimal::zero();
        $deductions = BigDecimal::zero();
        foreach (collect($items)->sortBy(fn ($line) => $allocations->get($line[0])?->product_variant_id ?? 0) as [$id, $quantity]) {
            $record = $allocations->get($id);
            if (! $record) {
                $this->reject('Ajratma qurilmaga tegishli emas.');
            }
            $variant = ProductVariant::lockForUpdate()->findOrFail($record->product_variant_id);
            $balance = $variant->inventory()->lockForUpdate()->first();
            $allocation = OfflineAllocation::lockForUpdate()->findOrFail($id);
            $snapshot = DeviceState::get('allocation.'.$id);
            if (! $snapshot || ! $balance || $allocation->status !== OfflineAllocationStatus::Active
                || $allocation->remaining_quantity < $quantity || $balance->offline_allocated_quantity < $quantity
                || $balance->quantity < $quantity || $allocation->allocated_at->getTimestamp() > $time->timestamp) {
                $this->reject('Ajratilgan qoldiq yetarli emas yoki ajratma yopilgan.');
            }

            $base = BigDecimal::of($snapshot['unit_price']);
            $discount = $snapshot['discount_type'] === null ? null : new ProductDiscount([
                'type' => $snapshot['discount_type'], 'value' => $snapshot['discount_value'],
            ]);
            $deduction = OrderPricing::discount($base, $quantity, $discount);
            $gross = $base->multipliedBy($quantity);
            $subtotal = $subtotal->plus($gross);
            $deductions = $deductions->plus($deduction);

            $balance->quantity -= $quantity;
            $balance->offline_allocated_quantity -= $quantity;
            $balance->save();
            $allocation->consumed_quantity += $quantity;
            if ($allocation->remaining_quantity === 0) {
                $allocation->status = OfflineAllocationStatus::Closed;
                $allocation->closed_at = now('UTC');
            }
            $allocation->save();
            $prepared[] = [
                'product_variant_id' => $variant->id, 'offline_allocation_id' => $id,
                'product_name' => $snapshot['product_name'], 'color_name' => $snapshot['color_name'],
                'size_name' => $snapshot['size_name'], 'sku' => $snapshot['sku'], 'quantity' => $quantity,
                'unit_price' => (string) $base, 'unit_cost' => $allocation->unit_cost_snapshot,
                'discount_amount' => (string) $deduction, 'total' => (string) $gross->minus($deduction),
            ];
        }

        $total = $subtotal->minus($deductions);
        if (! $total->isEqualTo($expected) || $subtotal->isGreaterThan('9999999999999999.99')) {
            $this->reject('Savdo summasi tasdiqlangan narxga mos kelmadi.');
        }

        $order = new Order;
        $order->forceFill([
            'order_number' => 'ORD-'.Str::ulid(), 'cashier_session_id' => $shift->id,
            'created_by' => $actor->id, 'pos_sync_operation_id' => $operation->id,
            'source' => OrderSource::Pos, 'status' => OrderStatus::Completed,
            'payment_condition' => OrderPaymentCondition::InStore, 'payment_status' => OrderPaymentStatus::Paid,
            'subtotal' => (string) $subtotal, 'discount_total' => (string) $deductions, 'total' => (string) $total,
            'occurred_at' => $time, 'sold_at' => $time,
        ])->save();
        $order->statusHistories()->create(['new_status' => OrderStatus::Completed, 'changed_by' => $actor->id]);
        foreach ($prepared as $index => $line) {
            $item = $order->items()->make()->forceFill($line + ['line_number' => $index + 1]);
            $item->save();
            $item->stockMovements()->make()->forceFill([
                'user_id' => $actor->id, 'product_variant_id' => $line['product_variant_id'],
                'quantity_change' => -$line['quantity'], 'unit_cost' => $line['unit_cost'],
                'type' => StockMovementType::Sale, 'occurred_at' => $time,
            ])->save();
        }
        if ($total->isPositive()) {
            $order->payments()->make()->forceFill([
                'cashier_session_id' => $shift->id, 'method' => PaymentMethod::Cash, 'status' => PaymentStatus::Succeeded,
                'amount' => (string) $total, 'paid_at' => $time,
            ])->save();
        }
    }

    private function result(PosSyncOperation $operation): array
    {
        $order = $operation->order()->first();

        return [
            'state' => $operation->status === PosSyncOperationStatus::Applied ? 'accepted' : 'rejected',
            'receipt' => $order ? route('pos.receipt', $order->order_number) : null,
            'error' => $operation->error_message,
            'synced_at' => $operation->synced_at?->toIso8601String(),
        ];
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['sale' => $message]);
    }
}
