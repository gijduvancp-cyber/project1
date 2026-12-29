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

    public function getBreadcrumbs(): array
    {
        $color = $this->getRecord();
        $color->loadMissing(['product', 'color']);

        return [
            ProductResource::getUrl() => 'Mahsulotlar',
            ProductResource::getUrl('edit', ['record' => $color->product_id]) => $color->product->name,
            $color->color->name,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('product')->label('Mahsulotga qaytish')->url(fn () => ProductResource::getUrl('edit', ['record' => $this->getRecord()->product_id]))];
    }
}
