<?php

namespace App\Models;

use App\Casts\BinaryUuid;
use App\Enums\OrderPaymentCondition;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Models\Concerns\HasBinaryUuid;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasBinaryUuid, HasFactory;

    protected $table = 'orders';

    protected $fillable = ['order_number', 'customer_id', 'notes'];

    protected function casts(): array
    {
        return [
            'uuid' => BinaryUuid::class,
            'customer_id' => 'integer',
            'created_by' => 'integer',
            'cashier_session_id' => 'integer',
            'pos_sync_operation_id' => 'integer',
            'source' => OrderSource::class,
            'status' => OrderStatus::class,
            'payment_condition' => OrderPaymentCondition::class,
            'payment_status' => OrderPaymentStatus::class,
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'sold_at' => 'datetime',
            'occurred_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function cashierSession(): BelongsTo
    {
        return $this->belongsTo(CashierSession::class, 'cashier_session_id');
    }

    public function posSyncOperation(): BelongsTo
    {
        return $this->belongsTo(PosSyncOperation::class, 'pos_sync_operation_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'order_id');
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class, 'order_id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SalesReturn::class, 'order_id');
    }

    public function replacementFor(): HasMany
    {
        return $this->hasMany(SalesReturn::class, 'replacement_order_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'order_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', OrderStatus::Pending);
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', OrderStatus::Completed);
    }

    public function scopeFromSource(Builder $query, OrderSource $source): Builder
    {
        return $query->where('source', $source);
    }

    /** Filter by order creation time in UTC; sale time is sold_at. */
    public function scopeBetweenDates(Builder $query, \DateTimeInterface $from, \DateTimeInterface $to): Builder
    {
        return $query->whereBetween('created_at', [
            Carbon::instance(\DateTime::createFromInterface($from))->utc()->format('Y-m-d H:i:s.u'),
            Carbon::instance(\DateTime::createFromInterface($to))->utc()->format('Y-m-d H:i:s.u'),
        ]);
    }
}
