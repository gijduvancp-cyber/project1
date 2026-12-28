<?php

namespace App\Filament\Resources\Catalog;

use App\Enums\ProductDiscountType;
use App\Models\ProductDiscount;
use App\Support\Presentation;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ProductDiscountsManager extends RelationManager
{
    protected static string $relationship = 'discounts';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')->options([1 => 'Percentage', 2 => 'Fixed amount'])->required()->in([1, 2]),
            CatalogFields::money('value')->required()->numeric()->minValue('0.01')->maxValue(fn (Get $get) => (int) $get('type') === 1 ? 100 : null),
            DateTimePicker::make('starts_at')->timezone('Asia/Tashkent')->required(),
            DateTimePicker::make('ends_at')->timezone('Asia/Tashkent'),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('type')->formatStateUsing(fn (ProductDiscountType $state) => Presentation::status($state)), TextColumn::make('value'), TextColumn::make('starts_at')->dateTime(timezone: 'Asia/Tashkent'), TextColumn::make('ends_at')->dateTime(timezone: 'Asia/Tashkent'), IconColumn::make('is_active')->boolean()])

            ->headerActions([
                CreateAction::make()->using(fn (array $data, Action $action) => CatalogFields::save(new ProductDiscount, [
                    ...$data,
                    'product_id' => $this->getOwnerRecord()->getKey(),
                ], "mountedActions.{$action->getNestingIndex()}.data")),
            ])
            ->recordActions([
                EditAction::make()->using(fn (Model $record, array $data, Action $action) => CatalogFields::save($record, $data, "mountedActions.{$action->getNestingIndex()}.data")),

            ]);
    }
}
