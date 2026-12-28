<?php

namespace App\Filament\Resources\Catalog;

use App\Models\Product;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            $product = CatalogFields::save(new Product, $data, 'data');
            VariantBatch::save($product, $data, 'data');

            return $product;
        }, 3);
    }
}
