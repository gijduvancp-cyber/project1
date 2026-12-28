<?php

namespace App\Filament\Resources\Catalog;

use App\Models\Color;
use App\Models\ProductColor;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;

class ProductColorResource extends Resource
{
    protected static ?string $model = ProductColor::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'rang';

    protected static ?string $pluralModelLabel = 'Mahsulot ranglari';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('color_id')->label('Color')->options(fn () => Color::orderBy('name')->pluck('name', 'id'))->searchable()->disabled(),
            CatalogFields::sortOrder(),
        ]);
    }

    public static function getRelations(): array
    {
        return [ColorImagesManager::class, ColorVariantsManager::class];
    }

    public static function getPages(): array
    {
        return ['edit' => EditProductColor::route('/{record}/edit')];
    }
}
