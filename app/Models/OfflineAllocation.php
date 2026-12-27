<?php

namespace App\Models;

use App\Casts\BinaryUuid;
use App\Enums\OfflineAllocationStatus;
use App\Models\Concerns\HasBinaryUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfflineAllocation extends Model
{
    use HasBinaryUuid, HasFactory;

    protected $table = 'offline_allocations';

    protected $fillable = ['pos_device_id', 'product_variant_id', 'allocated_at'];

    protected function casts(): array
    {
        return [
            'uuid' => BinaryUuid::class,
            'pos_device_id' => 'integer',
            'product_variant_id' => 'integer',
            'quantity' => 'integer',
            'consumed_quantity' => 'integer',
            'unit_cost_snapshot' => 'decimal:6',
            'status' => OfflineAllocationStatus::class,
            'allocated_at' => 'datetime',
            'closed_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function posDevice(): BelongsTo
    {
        return $this->belongsTo(PosDevice::class, 'pos_device_id');
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'offline_allocation_id');
    }

    public function getRemainingQuantityAttribute(): int
    {
        return $this->quantity - $this->consumed_quantity;
    }
}
