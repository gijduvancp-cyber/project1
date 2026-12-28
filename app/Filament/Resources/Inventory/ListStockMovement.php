<?php

namespace App\Filament\Resources\Inventory;

use Filament\Resources\Pages\ListRecords;

class ListStockMovement extends ListRecords
{
    protected static string $resource = StockMovementResource::class;

    protected static ?string $title = 'Ombor harakatlari';
}
