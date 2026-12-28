<?php

namespace App\Filament\Resources\Finance;

use Filament\Resources\Pages\ListRecords;

class ListPayment extends ListRecords
{
    protected static string $resource = PaymentResource::class;

    protected static ?string $title = 'To‘lovlar';
}
