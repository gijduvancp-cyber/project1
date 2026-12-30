<?php

namespace App\Filament\Resources\Catalog;

use App\Models\Brand;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BrandResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Ombor';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $navigationLabel = 'Brendlar';

    protected static ?string $model = Brand::class;

    protected static ?string $modelLabel = 'brend';

    protected static ?string $pluralModelLabel = 'Brendlar';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nomi')->required()->maxLength(150),
            TextInput::make('slug')->required()->maxLength(191)->alphaDash()->ascii()->unique(ignoreRecord: true),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->searchable()->sortable(), TextColumn::make('slug')->searchable()])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListBrands::route('/'), 'create' => CreateBrand::route('/create'), 'edit' => EditBrand::route('/{record}/edit')];
    }
}
