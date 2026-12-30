<?php

namespace App\Filament\Resources\Catalog;

use App\Models\Size;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SizeResource extends Resource
{
    protected static ?string $model = Size::class;

    protected static ?string $navigationLabel = 'Razmerlar';

    protected static string|\UnitEnum|null $navigationGroup = 'Ombor';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'razmer';

    protected static ?string $pluralModelLabel = 'Razmerlar';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('name')->label('Nomi')->required()->maxLength(50)->unique(ignoreRecord: true), CatalogFields::sortOrder()->label('Tartib')]);
    }

    public static function table(Table $table): Table
    {
        return $table

            ->columns([TextColumn::make('name')->label('Nomi')->searchable()->sortable(), TextColumn::make('sort_order')->label('Tartib')->sortable()])

            ->defaultSort('id', 'desc')
            ->recordActions([EditAction::make()->label('Tahrirlash')])->headerActions([CreateAction::make()->label('Qo‘shish')]);
    }

    public static function getPages(): array
    {
        return ['index' => ListSize::route('/')];
    }
}
