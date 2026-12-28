<?php

namespace Database\Factories;

use App\Models\Inventory;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

class InventoryFactory extends Factory
{
    protected $model = Inventory::class;

    public function definition(): array
    {
        return ['product_variant_id' => ProductVariant::factory(), 'quantity' => 0, 'reserved_quantity' => 0, 'offline_allocated_quantity' => 0, 'average_cost' => '0.000000'];
    }
}
