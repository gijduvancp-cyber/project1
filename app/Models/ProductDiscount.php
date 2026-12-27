<?php

namespace App\Models;

use App\Enums\ProductDiscountType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductDiscount extends Model
{
    protected $table = 'product_discounts';

    protected $fillable = ['product_id', 'type', 'value', 'starts_at', 'ends_at', 'is_active'];

    protected function casts(): array
    {
        return [
            'product_id' => 'integer',
            'type' => ProductDiscountType::class,
            'value' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function scopeCurrentlyActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('starts_at', '<=', now('UTC'))->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now('UTC')));
    }
}
