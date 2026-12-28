<?php

namespace App\Models;

use App\Enums\PaymentProvider;
use App\Enums\PaymentTransactionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends Model
{
    protected $table = 'payment_transactions';

    protected $fillable = ['payment_id', 'provider', 'external_transaction_id'];

    protected $hidden = ['metadata'];

    protected function casts(): array
    {
        return [
            'payment_id' => 'integer',
            'provider' => PaymentProvider::class,
            'status' => PaymentTransactionStatus::class,
            'metadata' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }
}
