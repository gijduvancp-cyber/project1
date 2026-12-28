<?php

namespace App\Filament\Resources\Catalog;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('slug')->required()->maxLength(191)->alphaDash()->ascii()->unique(ignoreRecord: true),
            TextInput::make('article')->required()->maxLength(64)->ascii()->unique(ignoreRecord: true),
            Select::make('category_id')->label('Category')->options(fn () => Category::orderBy('name')->pluck('name', 'id'))->searchable()->exists('categories', 'id')->required(),
            Select::make('brand_id')->label('Brand')->options(fn (?Product $record) => Brand::query()->where(fn ($query) => $query->active()->when($record?->brand_id, fn ($query, $brandId) => $query->orWhere('id', $brandId)))->orderBy('name')->pluck('name', 'id'))->searchable()->exists('brands', 'id'),
            Textarea::make('description')->maxLength(16000)->columnSpanFull(),
            CatalogFields::money('base_price')->required(),
            Toggle::make('is_active')->default(true),
            Toggle::make('is_published')->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->searchable()->sortable(), TextColumn::make('slug')->searchable(), TextColumn::make('article')->searchable(), TextColumn::make('category.name'), TextColumn::make('base_price'), IconColumn::make('is_active')->boolean(), IconColumn::make('is_published')->boolean()])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [ProductColorsManager::class, ProductDiscountsManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListProducts::route('/'), 'create' => CreateProduct::route('/create'), 'edit' => EditProduct::route('/{record}/edit')];
    }
}
