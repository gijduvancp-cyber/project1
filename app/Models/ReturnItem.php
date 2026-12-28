<?php

namespace App\Models;

use App\Enums\ReturnItemCondition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnItem extends Model
{
    protected $table = 'return_items';

    protected $fillable = ['return_id', 'order_id', 'order_item_id', 'condition', 'restock'];

    protected function casts(): array
    {
        return [
            'return_id' => 'integer',
            'order_id' => 'integer',
            'order_item_id' => 'integer',
            'quantity' => 'integer',
            'refund_amount' => 'decimal:2',
            'condition' => ReturnItemCondition::class,
            'restock' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function salesReturn(): BelongsTo
    {
        return $this->belongsTo(SalesReturn::class, 'return_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function originalOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
