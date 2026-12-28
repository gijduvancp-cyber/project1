<?php

namespace App\Filament\Resources\Catalog;

use Filament\Resources\Pages\ListRecords;

class ListSize extends ListRecords
{
    protected static string $resource = SizeResource::class;

    protected static ?string $title = 'Razmerlar';
}
