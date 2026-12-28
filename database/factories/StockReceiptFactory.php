<?php

namespace Database\Factories;

use App\Models\StockReceipt;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class StockReceiptFactory extends Factory
{
    protected $model = StockReceipt::class;

    public function definition(): array
    {
        return ['supplier_id' => Supplier::factory(), 'received_by' => User::factory(), 'reference_number' => 'R-'.Str::random(20), 'total_cost' => '0.00'];
    }
}
