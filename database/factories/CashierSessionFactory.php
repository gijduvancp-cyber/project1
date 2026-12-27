<?php

namespace Database\Factories;

use App\Enums\CashierSessionStatus;
use App\Models\CashierSession;
use App\Models\PosDevice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CashierSessionFactory extends Factory
{
    protected $model = CashierSession::class;

    public function definition(): array
    {
        return ['pos_device_id' => PosDevice::factory(), 'cash_register_id' => fn (array $attributes) => PosDevice::findOrFail($attributes['pos_device_id'])->cash_register_id, 'cashier_id' => User::factory(), 'opening_cash' => '0.00', 'opened_at' => now('UTC'), 'status' => CashierSessionStatus::Open];
    }
}
