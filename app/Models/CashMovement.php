<?php

namespace App\Models;

use App\Casts\BinaryUuid;
use App\Enums\CashMovementType;
use App\Models\Concerns\HasBinaryUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashMovement extends Model
{
    use HasBinaryUuid;

    protected $table = 'cash_movements';

    public const UPDATED_AT = null;

    protected $fillable = ['cashier_session_id', 'reason'];

    protected function casts(): array
    {
        return [
            'uuid' => BinaryUuid::class,
            'cashier_session_id' => 'integer',
            'type' => CashMovementType::class,
            'amount' => 'decimal:2',
            'user_id' => 'integer',
            'occurred_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function cashierSession(): BelongsTo
    {
        return $this->belongsTo(CashierSession::class, 'cashier_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
