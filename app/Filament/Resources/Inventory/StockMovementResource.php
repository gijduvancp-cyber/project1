<?php

namespace App\Filament\Resources\Inventory;

use App\Filament\Support\AdminUi;
use App\Models\StockMovement;
use App\Support\Presentation;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StockMovementResource extends Resource
{
    protected static ?string $model = StockMovement::class;

    protected static ?string $navigationLabel = 'Ombor harakatlari';

    protected static string|\UnitEnum|null $navigationGroup = 'Ombor';

    public static function canViewAny(): bool
    {
        return AdminUi::allows('inventory.manage');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['productVariant', 'user']))
            ->columns([TextColumn::make('productVariant.sku')->label('SKU')->searchable(),
                AdminUi::badge('type', 'Harakat'), TextColumn::make('quantity_change')->label('Miqdor'),
                TextColumn::make('unit_cost')->label('Birlik tannarxi')->formatStateUsing(fn ($state) => $state === null ? null : Presentation::money($state))->visible(fn () => AdminUi::allows('finance.view')),
                TextColumn::make('reference_type')->label('Manba'), TextColumn::make('reference_id')->label('Manba raqami'),
                TextColumn::make('user.name')->label('Xodim'), TextColumn::make('occurred_at')->label('Vaqt')->dateTime(timezone: 'Asia/Tashkent')->sortable()])

            ->defaultSort('occurred_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ListStockMovement::route('/')];
    }
}
