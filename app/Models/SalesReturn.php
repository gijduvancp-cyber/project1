<?php

namespace App\Models;

use App\Casts\BinaryUuid;
use App\Enums\SalesReturnStatus;
use App\Enums\SalesReturnType;
use App\Models\Concerns\HasBinaryUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesReturn extends Model
{
    use HasBinaryUuid, HasFactory;

    protected $table = 'returns';

    protected $fillable = ['order_id', 'replacement_order_id', 'reason'];

    protected function casts(): array
    {
        return [
            'uuid' => BinaryUuid::class,
            'order_id' => 'integer',
            'processed_by' => 'integer',
            'replacement_order_id' => 'integer',
            'type' => SalesReturnType::class,
            'status' => SalesReturnStatus::class,
            'total_amount' => 'decimal:2',
            'processed_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function replacementOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'replacement_order_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReturnItem::class, 'return_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class, 'return_id');
    }
}
