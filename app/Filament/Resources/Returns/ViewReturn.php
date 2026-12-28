<?php

namespace App\Filament\Resources\Returns;

use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;

class ViewReturn extends ViewRecord
{
    protected static string $resource = SalesReturnResource::class;

    protected function resolveRecord(int|string $key): Model
    {
        return parent::resolveRecord($key)->load(['order', 'processor', 'items.orderItem', 'replacementOrder.items']);
    }
}
