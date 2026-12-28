<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class StockReceiptItem extends Model
{
    protected $table = 'stock_receipt_items';

    protected $fillable = ['stock_receipt_id', 'product_variant_id'];

    protected function casts(): array
    {
        return [
            'stock_receipt_id' => 'integer',
            'product_variant_id' => 'integer',
            'quantity' => 'integer',
            'unit_cost' => 'decimal:6',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function stockReceipt(): BelongsTo
    {
        return $this->belongsTo(StockReceipt::class, 'stock_receipt_id');
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function stockMovements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference');
    }
}
