<?php

namespace App\Models;

use App\Casts\BinaryUuid;
use App\Enums\StockReceiptStatus;
use App\Models\Concerns\HasBinaryUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockReceipt extends Model
{
    use HasBinaryUuid, HasFactory;

    protected $table = 'stock_receipts';

    protected $fillable = ['supplier_id', 'reference_number'];

    protected $hidden = ['intake_hash'];

    protected function casts(): array
    {
        return [
            'uuid' => BinaryUuid::class,
            'supplier_id' => 'integer',
            'received_by' => 'integer',
            'total_cost' => 'decimal:2',
            'status' => StockReceiptStatus::class,
            'received_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockReceiptItem::class, 'stock_receipt_id');
    }
}
