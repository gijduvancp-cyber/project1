<?php

namespace App\Filament\Resources\Catalog;

use App\Models\ProductVariant;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ColorVariantsManager extends RelationManager
{
    protected static string $relationship = 'variants';

    protected static ?string $title = 'Variantlar';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            CatalogFields::size(),
            TextInput::make('sku')->required()->maxLength(64)->ascii()->unique(ignoreRecord: true),
            TextInput::make('barcode')->required()->maxLength(64)->ascii()->unique(ignoreRecord: true),
            CatalogFields::money('price_override'),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('size.name')->label('Razmer'), TextColumn::make('sku')->searchable(), TextColumn::make('barcode')->searchable(), TextColumn::make('effective_base_price')->label('Amaldagi asosiy narx'), IconColumn::make('is_active')->label('Faol')->boolean()])

            ->modifyQueryUsing(fn ($query) => $query->with('productColor.product'))
            ->headerActions([
                CreateAction::make()->using(fn (array $data, Action $action) => CatalogFields::save(new ProductVariant, [
                    ...$data,
                    'product_color_id' => $this->getOwnerRecord()->getKey(),
                ], "mountedActions.{$action->getNestingIndex()}.data")),
            ])
            ->recordActions([
                EditAction::make()->using(fn (Model $record, array $data, Action $action) => CatalogFields::save($record, $data, "mountedActions.{$action->getNestingIndex()}.data")),

            ]);
    }
}
