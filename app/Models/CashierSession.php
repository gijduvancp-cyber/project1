<?php

namespace App\Models;

use App\Casts\BinaryUuid;
use App\Enums\CashierSessionStatus;
use App\Models\Concerns\HasBinaryUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashierSession extends Model
{
    use HasBinaryUuid, HasFactory;

    protected $table = 'cashier_sessions';

    protected $fillable = ['cash_register_id', 'pos_device_id'];

    protected function casts(): array
    {
        return [
            'uuid' => BinaryUuid::class,
            'cash_register_id' => 'integer',
            'cashier_id' => 'integer',
            'pos_device_id' => 'integer',
            'opening_cash' => 'decimal:2',
            'closing_cash' => 'decimal:2',
            'expected_cash' => 'decimal:2',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'status' => CashierSessionStatus::class,
            'open_register_id' => 'integer',
            'open_cashier_id' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function cashRegister(): BelongsTo
    {
        return $this->belongsTo(CashRegister::class, 'cash_register_id');
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function posDevice(): BelongsTo
    {
        return $this->belongsTo(PosDevice::class, 'pos_device_id');
    }

    public function cashMovements(): HasMany
    {
        return $this->hasMany(CashMovement::class, 'cashier_session_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'cashier_session_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'cashier_session_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class, 'cashier_session_id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'cashier_session_id');
    }

    public function getCashDifferenceAttribute(): ?string
    {
        if ($this->closing_cash === null || $this->expected_cash === null) {
            return null;
        }

        $cents = (int) str_replace('.', '', $this->closing_cash) - (int) str_replace('.', '', $this->expected_cash);

        return ($cents < 0 ? '-' : '').intdiv(abs($cents), 100).'.'.str_pad((string) (abs($cents) % 100), 2, '0', STR_PAD_LEFT);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', CashierSessionStatus::Open);
    }

    public function scopeClosed(Builder $query): Builder
    {
        return $query->where('status', CashierSessionStatus::Closed);
    }
}
