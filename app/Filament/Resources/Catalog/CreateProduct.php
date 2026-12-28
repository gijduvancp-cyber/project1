<?php

namespace App\Filament\Resources\Catalog;

use App\Models\Product;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return CatalogFields::save(new Product, $data, 'data');
    }
}
