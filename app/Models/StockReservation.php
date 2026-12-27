<?php

namespace App\Models;

use App\Enums\StockReservationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockReservation extends Model
{
    protected $table = 'stock_reservations';

    protected $fillable = ['order_item_id', 'product_variant_id'];

    protected function casts(): array
    {
        return [
            'order_item_id' => 'integer',
            'product_variant_id' => 'integer',
            'quantity' => 'integer',
            'expires_at' => 'datetime',
            'status' => StockReservationStatus::class,
            'released_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', StockReservationStatus::Active)->where('expires_at', '>', now('UTC'));
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->where('status', StockReservationStatus::Active)->where('expires_at', '<=', now('UTC'));
    }
}
