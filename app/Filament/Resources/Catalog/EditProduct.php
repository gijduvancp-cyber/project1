<?php

namespace App\Filament\Resources\Catalog;

use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('addVariants')->label('Variantlar qo‘shish')
                ->authorize('update')->schema(VariantBatch::fields())
                ->action(fn (array $data, Action $action) => DB::transaction(
                    fn () => VariantBatch::save($this->getRecord(), $data, "mountedActions.{$action->getNestingIndex()}.data"), 3,
                )),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return CatalogFields::save($record, $data, 'data');
    }
}
