<?php

namespace Database\Factories;

use App\Enums\SalesReturnStatus;
use App\Enums\SalesReturnType;
use App\Models\Order;
use App\Models\SalesReturn;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SalesReturnFactory extends Factory
{
    protected $model = SalesReturn::class;

    public function definition(): array
    {
        return ['order_id' => Order::factory(), 'processed_by' => User::factory(), 'type' => SalesReturnType::Return, 'reason' => 'Test return', 'status' => SalesReturnStatus::Pending, 'total_amount' => '0.00'];
    }
}
