<?php

namespace App\Filament\Resources\Catalog;

use App\Models\Category;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateCategory extends CreateRecord
{
    protected static string $resource = CategoryResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return CatalogFields::save(new Category, $data, 'data');
    }
}
