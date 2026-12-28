<?php

namespace App\Filament\Resources\Catalog;

use App\Models\Brand;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateBrand extends CreateRecord
{
    protected static string $resource = BrandResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return CatalogFields::save(new Brand, $data, 'data');
    }
}
