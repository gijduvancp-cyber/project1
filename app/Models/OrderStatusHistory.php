<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStatusHistory extends Model
{
    protected $table = 'order_status_histories';

    public const UPDATED_AT = null;

    protected $fillable = ['order_id', 'old_status', 'new_status', 'changed_by', 'notes'];

    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'old_status' => OrderStatus::class,
            'new_status' => OrderStatus::class,
            'changed_by' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
