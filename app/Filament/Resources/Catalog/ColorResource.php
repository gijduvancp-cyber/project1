<?php

namespace App\Filament\Resources\Catalog;

use App\Models\Color;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ColorResource extends Resource
{
    protected static ?string $model = Color::class;

    protected static ?string $navigationLabel = 'Ranglar';

    protected static string|\UnitEnum|null $navigationGroup = 'Ombor';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'rang';

    protected static ?string $pluralModelLabel = 'Ranglar';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('name')->label('Nomi')->required()->maxLength(100)->unique(ignoreRecord: true), ColorPicker::make('hex_code')->label('Rang')->regex('/\A#[0-9a-fA-F]{6}\z/')]);
    }

    public static function table(Table $table): Table
    {
        return $table

            ->columns([TextColumn::make('name')->label('Nomi')->searchable()->sortable(), ColorColumn::make('hex_code')->label('Rang')])

            ->defaultSort('id', 'desc')
            ->recordActions([EditAction::make()->label('Tahrirlash')])->headerActions([CreateAction::make()->label('Qo‘shish')]);
    }

    public static function getPages(): array
    {
        return ['index' => ListColor::route('/')];
    }
}
