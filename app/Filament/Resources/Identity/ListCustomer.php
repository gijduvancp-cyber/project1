<?php

namespace App\Filament\Resources\Identity;

use Filament\Resources\Pages\ListRecords;

class ListCustomer extends ListRecords
{
    protected static string $resource = CustomerResource::class;

    protected static ?string $title = 'Mijozlar';
}
