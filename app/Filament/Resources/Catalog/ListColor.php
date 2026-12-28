<?php

namespace App\Filament\Resources\Catalog;

use Filament\Resources\Pages\ListRecords;

class ListColor extends ListRecords
{
    protected static string $resource = ColorResource::class;

    protected static ?string $title = 'Ranglar';
}
