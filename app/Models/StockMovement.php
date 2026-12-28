<?php

namespace App\Models;

use App\Casts\BinaryUuid;
use App\Enums\StockMovementType;
use App\Models\Concerns\HasBinaryUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockMovement extends Model
{
    use HasBinaryUuid;

    protected $table = 'stock_movements';

    public const UPDATED_AT = null;

    protected $fillable = ['product_variant_id', 'reason'];

    protected function casts(): array
    {
        return [
            'uuid' => BinaryUuid::class,
            'product_variant_id' => 'integer',
            'type' => StockMovementType::class,
            'quantity_change' => 'integer',
            'unit_cost' => 'decimal:6',
            'reference_id' => 'integer',
            'user_id' => 'integer',
            'occurred_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'reference_type', 'reference_id');
    }
}
