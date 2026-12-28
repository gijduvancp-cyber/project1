<?php

namespace App\Filament\Resources\Identity;

use Filament\Resources\Pages\ListRecords;

class ListStaff extends ListRecords
{
    protected static string $resource = StaffResource::class;

    protected static ?string $title = 'Xodimlar';
}
