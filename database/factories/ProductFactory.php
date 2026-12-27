<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return ['category_id' => Category::factory(), 'name' => 'Test product', 'slug' => 'product-'.Str::random(20), 'article' => 'A-'.Str::random(20), 'base_price' => '100000.00'];
    }
}
