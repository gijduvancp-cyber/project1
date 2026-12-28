<?php

namespace App\Filament\Resources\Catalog;

use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditProductColor extends EditRecord
{
    protected static string $resource = ProductColorResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return CatalogFields::save($record, $data, 'data');
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('product')->label('Back to product')->url(fn () => ProductResource::getUrl('edit', ['record' => $this->getRecord()->product_id]))];
    }
}
