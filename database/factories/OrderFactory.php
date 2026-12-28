<?php

namespace Database\Factories;

use App\Enums\OrderPaymentCondition;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return ['order_number' => 'O-'.Str::random(20), 'source' => OrderSource::Website, 'status' => OrderStatus::Pending, 'payment_condition' => OrderPaymentCondition::Prepaid, 'payment_status' => OrderPaymentStatus::Unpaid, 'subtotal' => '0.00', 'discount_total' => '0.00', 'delivery_fee' => '0.00', 'total' => '0.00'];
    }
}
