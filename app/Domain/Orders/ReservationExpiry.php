<?php

namespace App\Domain\Orders;

use App\Enums\StockReservationStatus;
use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\StockReservation;
use Illuminate\Support\Facades\DB;

final class ReservationExpiry
{
    public function run(): void
    {
        StockReservation::expired()->select('product_variant_id')->distinct()
            ->chunkById(100, function ($variants): void {
                foreach ($variants as $row) {
                    DB::transaction(function () use ($row): void {
                        $variant = ProductVariant::query()->lockForUpdate()->findOrFail($row->product_variant_id);
                        $inventory = $variant->inventory()->lockForUpdate()->firstOrFail();
                        $this->releaseLocked($inventory);
                    }, 3);
                }
            }, 'product_variant_id');
    }

    // The caller holds the variant lock followed by its inventory lock.
    public function releaseLocked(Inventory $inventory): void
    {
        $reservations = StockReservation::expired()->whereIn('product_variant_id',
            ProductVariant::where('pool_variant_id', $inventory->getKey())->select('id'))
            ->lockForUpdate()->get();

        if ($reservations->isEmpty()) {
            return;
        }

        $inventory->reserved_quantity -= $reservations->sum('quantity');
        $inventory->save();

        StockReservation::whereKey($reservations->modelKeys())->update([
            'status' => StockReservationStatus::Expired,
            'released_at' => now('UTC'),
        ]);
    }
}
