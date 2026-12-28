<?php

namespace App\Filament\Resources\Catalog;

use App\Models\ProductColor;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductColorsManager extends RelationManager
{
    protected static string $relationship = 'productColors';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            CatalogFields::color(),
            CatalogFields::sortOrder(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('color.name')->searchable(), TextColumn::make('sort_order')->sortable()])
            ->defaultSort('sort_order')

            ->headerActions([
                CreateAction::make()->using(fn (array $data, Action $action) => CatalogFields::save(new ProductColor, [
                    ...$data,
                    'product_id' => $this->getOwnerRecord()->getKey(),
                ], "mountedActions.{$action->getNestingIndex()}.data")),
            ])
            ->recordActions([

                Action::make('manage')->label('Rasmlar va variantlar')->url(fn (ProductColor $record) => ProductColorResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
