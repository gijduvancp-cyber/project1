<?php

namespace App\Filament\Resources\Inventory;

use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;

class ViewStockReceipt extends ViewRecord
{
    protected static string $resource = StockReceiptResource::class;

    protected function resolveRecord(int|string $key): Model
    {
        return parent::resolveRecord($key)->load(['supplier', 'receiver', 'items.productVariant.productColor.product',
            'items.productVariant.productColor.color']);
    }
}
