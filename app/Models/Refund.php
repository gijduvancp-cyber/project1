<?php

namespace App\Models;

use App\Casts\BinaryUuid;
use App\Enums\RefundStatus;
use App\Models\Concerns\HasBinaryUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    use HasBinaryUuid;

    protected $table = 'refunds';

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'uuid' => BinaryUuid::class,
            'payment_id' => 'integer',
            'order_id' => 'integer',
            'return_id' => 'integer',
            'cashier_session_id' => 'integer',
            'amount' => 'decimal:2',
            'status' => RefundStatus::class,
            'refunded_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function salesReturn(): BelongsTo
    {
        return $this->belongsTo(SalesReturn::class, 'return_id');
    }

    public function cashierSession(): BelongsTo
    {
        return $this->belongsTo(CashierSession::class, 'cashier_session_id');
    }
}
