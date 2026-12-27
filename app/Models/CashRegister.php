<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashRegister extends Model
{
    use HasFactory;

    protected $table = 'cash_registers';

    protected $fillable = ['name', 'code', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function posDevices(): HasMany
    {
        return $this->hasMany(PosDevice::class, 'cash_register_id');
    }

    public function cashierSessions(): HasMany
    {
        return $this->hasMany(CashierSession::class, 'cash_register_id');
    }
}
