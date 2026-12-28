<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class OrderItem extends Model
{
    use HasFactory;

    protected $table = 'order_items';

    protected $fillable = ['order_id', 'line_number', 'product_variant_id', 'product_name', 'color_name', 'size_name', 'sku'];

    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'line_number' => 'integer',
            'product_variant_id' => 'integer',
            'offline_allocation_id' => 'integer',
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'unit_cost' => 'decimal:6',
            'discount_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function offlineAllocation(): BelongsTo
    {
        return $this->belongsTo(OfflineAllocation::class, 'offline_allocation_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(StockReservation::class, 'order_item_id');
    }

    public function stockMovements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference');
    }

    public function returnItems(): HasMany
    {
        return $this->hasMany(ReturnItem::class, 'order_item_id');
    }
}
