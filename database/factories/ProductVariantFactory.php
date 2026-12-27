<?php

namespace Database\Factories;

use App\Models\ProductColor;
use App\Models\ProductVariant;
use App\Models\Size;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductVariantFactory extends Factory
{
    protected $model = ProductVariant::class;

    public function definition(): array
    {
        return ['product_color_id' => ProductColor::factory(), 'size_id' => Size::factory(), 'sku' => 'SKU-'.Str::random(20), 'barcode' => 'BAR-'.Str::random(20)];
    }
}
