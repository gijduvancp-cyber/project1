<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return ['order_id' => Order::factory()->state(['subtotal' => '100000.00', 'total' => '100000.00']), 'method' => PaymentMethod::Cash, 'amount' => '100000.00', 'status' => PaymentStatus::Pending];
    }
}
