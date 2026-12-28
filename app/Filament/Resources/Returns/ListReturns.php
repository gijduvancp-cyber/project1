<?php

namespace App\Filament\Resources\Returns;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListReturns extends ListRecords
{
    protected static string $resource = SalesReturnResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Qaytarim yoki almashtiruv yozish')];
    }
}
