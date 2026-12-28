<?php

namespace App\Domain\Pos\Offline;

use App\Domain\Pos\PosAccess;
use App\Enums\OfflineAllocationStatus;
use App\Models\OfflineAllocation;
use App\Models\PosDevice;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Allocations
{
    public function add(User $actor, int $deviceId, int $variantId, int $quantity): void
    {
        abort_unless(PosAccess::manage($actor), 403);
        DB::transaction(function () use ($deviceId, $variantId, $quantity): void {
            $device = PosDevice::where('is_active', true)->whereHas('cashRegister', fn ($query) => $query->where('is_active', true))
                ->lockForUpdate()->findOrFail($deviceId);
            $variant = ProductVariant::with('productColor')->findOrFail($variantId);
            $product = Product::active()->lockForUpdate()->findOrFail($variant->productColor->product_id);
            $variant = ProductVariant::active()->with(['productColor.color', 'size'])->lockForUpdate()->findOrFail($variantId);
            $inventory = $variant->inventory()->lockForUpdate()->first();
            if (! $inventory || $quantity < 1 || $quantity > $inventory->available_quantity) {
                throw ValidationException::withMessages(['quantity' => 'Ajratish uchun qoldiq yetarli emas.']);
            }
            if ($device->offlineAllocations()->where('status', OfflineAllocationStatus::Active)->count() >= 250) {
                throw ValidationException::withMessages(['device' => 'Qurilma uchun 250 ta ochiq ajratma chegarasi.']);
            }

            $discount = $product->discounts()->currentlyActive()->orderByDesc('starts_at')->orderByDesc('id')->lockForUpdate()->first();
            $allocation = $device->offlineAllocations()->make(['product_variant_id' => $variantId, 'allocated_at' => now('UTC')]);
            $allocation->forceFill([
                'quantity' => $quantity, 'consumed_quantity' => 0, 'status' => OfflineAllocationStatus::Active,
                'unit_cost_snapshot' => $inventory->average_cost,
            ])->save();
            DeviceState::put('allocation.'.$allocation->id, [
                'product_name' => $product->name, 'color_name' => $variant->productColor->color->name,
                'size_name' => $variant->size->name, 'sku' => $variant->sku, 'barcode' => $variant->barcode,
                'unit_price' => $variant->price_override ?? $product->base_price,
                'discount_type' => $discount?->type->value, 'discount_value' => $discount?->value,
            ]);

            $inventory->offline_allocated_quantity += $quantity;
            $inventory->save();
        }, 3);
    }

    public function release(User $actor, int $id): void
    {
        abort_unless(PosAccess::manage($actor), 403);
        DB::transaction(function () use ($id): void {
            $record = OfflineAllocation::findOrFail($id);
            $device = PosDevice::lockForUpdate()->findOrFail($record->pos_device_id);
            if (DeviceState::get('lease.'.$device->id)) {
                throw ValidationException::withMessages(['device' => 'Avval qurilma navbatini solishtiring va juftlashni yakunlang.']);
            }
            $variant = ProductVariant::lockForUpdate()->findOrFail($record->product_variant_id);
            $inventory = $variant->inventory()->lockForUpdate()->firstOrFail();
            $allocation = OfflineAllocation::lockForUpdate()->findOrFail($id);
            if ($allocation->status === OfflineAllocationStatus::Closed) {
                return;
            }
            $inventory->offline_allocated_quantity -= $allocation->remaining_quantity;
            $inventory->save();
            $allocation->forceFill(['status' => OfflineAllocationStatus::Closed, 'closed_at' => now('UTC')])->save();
        }, 3);
    }
}
