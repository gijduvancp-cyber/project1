<?php

namespace App\Models;

use App\Casts\BinaryUuid;
use App\Models\Concerns\HasBinaryUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PosDevice extends Model
{
    use HasBinaryUuid, HasFactory;

    protected $table = 'pos_devices';

    protected $fillable = ['cash_register_id', 'name', 'last_synced_at', 'is_active'];

    protected function casts(): array
    {
        return [
            'uuid' => BinaryUuid::class,
            'cash_register_id' => 'integer',
            'last_synced_at' => 'datetime',
            'last_sync_cursor' => 'integer',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function cashRegister(): BelongsTo
    {
        return $this->belongsTo(CashRegister::class, 'cash_register_id');
    }

    public function cashierSessions(): HasMany
    {
        return $this->hasMany(CashierSession::class, 'pos_device_id');
    }

    public function offlineAllocations(): HasMany
    {
        return $this->hasMany(OfflineAllocation::class, 'pos_device_id');
    }

    public function syncOperations(): HasMany
    {
        return $this->hasMany(PosSyncOperation::class, 'pos_device_id');
    }
}
