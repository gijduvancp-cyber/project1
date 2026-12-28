<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Delivery extends Model
{
    protected $table = 'deliveries';

    protected $fillable = ['order_id', 'recipient_name', 'phone', 'region', 'district', 'address', 'landmark', 'customer_note', 'delivered_at'];

    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'status' => DeliveryStatus::class,
            'delivered_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
