<?php

namespace App\Domain\Operations;

use App\Enums\StockMovementType;
use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class StockCount
{
    public function post(User $actor, string $sku, int $expected, int $counted, string $reason): void
    {
        abort_unless($actor->canAccessPanel(Filament::getPanel('admin')) && $actor->can('inventory.manage'), 403);

        DB::transaction(function () use ($actor, $sku, $expected, $counted, $reason): void {
            $variant = ProductVariant::where('sku', $sku)->lockForUpdate()->firstOrFail();
            $inventory = $variant->inventory()->lockForUpdate()->first() ?? new Inventory;
            $before = $inventory->quantity ?? 0;
            $cost = $inventory->average_cost ?? '0.000000';
            $delta = $counted - $before;
            if ($expected !== $before) {
                throw ValidationException::withMessages(['expected' => 'Qoldiq o‘zgardi. Qayta sanang va tekshiring.']);
            }
            if ($counted < ($inventory->reserved_quantity ?? 0) + ($inventory->offline_allocated_quantity ?? 0)
                || $counted > 4294967295 || $delta < -2147483648 || $delta > 2147483647) {
                throw ValidationException::withMessages(['counted' => 'Miqdor band qilingan va oflayn ajratilgan birliklarni qoplashi kerak.']);
            }
            $movement = null;
            if ($delta !== 0) {
                $inventory->forceFill(['product_variant_id' => $variant->id, 'quantity' => $counted, 'average_cost' => $cost])->save();
                $movement = new StockMovement;
                $movement->forceFill([
                    'type' => StockMovementType::Adjustment, 'product_variant_id' => $variant->id,
                    'quantity_change' => $delta, 'unit_cost' => $cost, 'reason' => $reason,
                    'user_id' => $actor->id, 'occurred_at' => now('UTC'),
                ])->save();
            }
            Audit::record($actor, 'inventory.counted', $variant, ['physical' => $before], [
                'physical' => $counted, 'reason' => $reason, 'movement_id' => $movement?->id,
            ]);
        }, 3);
    }
}
