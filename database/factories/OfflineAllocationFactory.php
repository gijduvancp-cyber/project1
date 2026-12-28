<?php

namespace Database\Factories;

use App\Enums\OfflineAllocationStatus;
use App\Models\OfflineAllocation;
use App\Models\PosDevice;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

class OfflineAllocationFactory extends Factory
{
    protected $model = OfflineAllocation::class;

    public function definition(): array
    {
        return ['pos_device_id' => PosDevice::factory(), 'product_variant_id' => ProductVariant::factory(), 'quantity' => 1, 'consumed_quantity' => 0, 'unit_cost_snapshot' => '0.000000', 'status' => OfflineAllocationStatus::Active, 'allocated_at' => now('UTC')];
    }
}
