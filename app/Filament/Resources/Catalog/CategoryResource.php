<?php

namespace App\Filament\Resources\Catalog;

use App\Models\Category;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CategoryResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Ombor';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $navigationLabel = 'Kategoriyalar';

    protected static ?string $model = Category::class;

    protected static ?string $modelLabel = 'kategoriya';

    protected static ?string $pluralModelLabel = 'Kategoriyalar';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nomi')->required()->maxLength(150),
            TextInput::make('slug')->required()->maxLength(191)->alphaDash()->ascii()->unique(ignoreRecord: true),
            Select::make('parent_id')->label('Yuqori kategoriya')->options(fn () => Category::orderBy('name')->pluck('name', 'id'))->searchable()->exists('categories', 'id'),
            TextInput::make('sort_order')->integer()->minValue(0)->maxValue(4294967295)->default(0)->required(),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->searchable()->sortable(), TextColumn::make('slug')->searchable(), TextColumn::make('parent.name'), IconColumn::make('is_active')->boolean()])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCategories::route('/'), 'create' => CreateCategory::route('/create'), 'edit' => EditCategory::route('/{record}/edit')];
    }
}
