<?php

namespace App\Filament\Resources\Inventory;

use Filament\Resources\Pages\ListRecords;

class ListStockBalances extends ListRecords
{
    protected static string $resource = StockBalanceResource::class;

    protected static ?string $title = 'Ombor qoldig‘i';
}
