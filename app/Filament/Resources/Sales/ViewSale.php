<?php

namespace App\Filament\Resources\Sales;

use App\Enums\OrderSource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;

class ViewSale extends ViewRecord
{
    protected static string $resource = SaleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('receipt')->label('Chekni ko‘rish')->url(fn (): string => route('pos.receipt', $this->record->order_number))
                ->openUrlInNewTab()->visible(fn (): bool => $this->record->source === OrderSource::Pos),
            Action::make('newSale')->label('Yangi savdo')->url(fn (): string => SaleResource::getUrl('create', ['new' => 1]))
                ->visible(fn (): bool => static::getResource()::canCreate()),
        ];
    }

    protected function resolveRecord(int|string $key): Model
    {
        return parent::resolveRecord($key)->load(['creator', 'items', 'payments']);
    }
}
