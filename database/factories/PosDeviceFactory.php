<?php

namespace Database\Factories;

use App\Models\CashRegister;
use App\Models\PosDevice;
use Illuminate\Database\Eloquent\Factories\Factory;

class PosDeviceFactory extends Factory
{
    protected $model = PosDevice::class;

    public function definition(): array
    {
        return ['cash_register_id' => CashRegister::factory(), 'name' => 'Test device'];
    }
}
