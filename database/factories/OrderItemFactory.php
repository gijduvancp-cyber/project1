<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory()->state(['subtotal' => '100000.00', 'total' => '100000.00']),
            'line_number' => 1,
            'product_variant_id' => ProductVariant::factory(),
            'product_name' => fn (array $attributes) => ProductVariant::findOrFail($attributes['product_variant_id'])->productColor->product->name,
            'color_name' => fn (array $attributes) => ProductVariant::findOrFail($attributes['product_variant_id'])->productColor->color->name,
            'size_name' => fn (array $attributes) => ProductVariant::findOrFail($attributes['product_variant_id'])->size->name,
            'sku' => fn (array $attributes) => ProductVariant::findOrFail($attributes['product_variant_id'])->sku,
            'quantity' => 1,
            'unit_price' => '100000.00',
            'unit_cost' => '50000.000000',
            'discount_amount' => '0.00',
            'total' => '100000.00',
        ];
    }
}
