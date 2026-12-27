<?php

namespace App\Models;

use App\Casts\BinaryUuid;
use App\Enums\PosSyncOperationStatus;
use App\Enums\PosSyncOperationType;
use App\Models\Concerns\HasBinaryUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PosSyncOperation extends Model
{
    use HasBinaryUuid;

    protected $table = 'pos_sync_operations';

    protected $fillable = ['pos_device_id'];

    protected $hidden = ['payload', 'payload_hash', 'error_message'];

    protected function casts(): array
    {
        return [
            'uuid' => BinaryUuid::class,
            'pos_device_id' => 'integer',
            'sequence_number' => 'integer',
            'operation_type' => PosSyncOperationType::class,
            'payload' => 'array',
            'status' => PosSyncOperationStatus::class,
            'occurred_at' => 'datetime',
            'synced_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function posDevice(): BelongsTo
    {
        return $this->belongsTo(PosDevice::class, 'pos_device_id');
    }

    public function order(): HasOne
    {
        return $this->hasOne(Order::class, 'pos_sync_operation_id');
    }
}
