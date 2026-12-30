<?php

namespace App\Filament\Resources\Inventory;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStockReceipts extends ListRecords
{
    protected static string $resource = StockReceiptResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Kirim qo‘shish')];
    }
}
