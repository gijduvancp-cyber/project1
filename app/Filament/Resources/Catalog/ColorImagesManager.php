<?php

namespace App\Filament\Resources\Catalog;

use App\Models\ProductImage;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ColorImagesManager extends RelationManager
{
    protected static string $relationship = 'images';

    protected static ?string $title = 'Rasmlar';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('path')->label('Rasm')->disk(config('catalog.image_disk'))->directory('catalog/colors')
                ->visibility('public')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)
                ->preventFilePathTampering()->required(),
            TextInput::make('alt_text')->label('Rasm tavsifi')->maxLength(255),
            CatalogFields::sortOrder(),
            Toggle::make('is_primary')->label('Asosiy rasm'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->modelLabel('rasm')->columns([ImageColumn::make('path')->label('Rasm')->disk(config('catalog.image_disk'))->visibility('public'), TextColumn::make('alt_text')->label('Rasm tavsifi'), TextColumn::make('sort_order')->label('Tartib')->sortable(), IconColumn::make('is_primary')->label('Asosiy rasm')->boolean()])
            ->defaultSort('sort_order')

            ->headerActions([
                CreateAction::make()->using(fn (array $data, Action $action) => CatalogFields::save(new ProductImage, [
                    ...$data,
                    'product_color_id' => $this->getOwnerRecord()->getKey(),
                ], "mountedActions.{$action->getNestingIndex()}.data")),
            ])
            ->recordActions([
                EditAction::make()->using(fn (Model $record, array $data, Action $action) => CatalogFields::save($record, $data, "mountedActions.{$action->getNestingIndex()}.data")),
                DeleteAction::make(),
            ]);
    }
}
