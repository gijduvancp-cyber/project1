<?php

namespace App\Filament\Resources\Catalog;

use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditBrand extends EditRecord
{
    protected static string $resource = BrandResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return CatalogFields::save($record, $data, 'data');
    }
}
