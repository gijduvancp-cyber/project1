<?php

namespace Database\Factories;

use App\Models\CashRegister;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CashRegisterFactory extends Factory
{
    protected $model = CashRegister::class;

    public function definition(): array
    {
        return ['name' => 'Test register', 'code' => 'POS-'.Str::random(16)];
    }
}
