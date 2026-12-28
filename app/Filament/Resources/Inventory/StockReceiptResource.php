<?php

namespace App\Filament\Resources\Inventory;

use App\Enums\StockReceiptStatus;
use App\Models\ProductVariant;
use App\Models\StockReceipt;
use App\Models\Supplier;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class StockReceiptResource extends Resource
{
    protected static ?string $model = StockReceipt::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Inventory';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('supplier_id')->label('Supplier')
                ->options(fn () => Supplier::orderBy('name')->pluck('name', 'id'))
                ->searchable()->required()->exists('suppliers', 'id')
                ->createOptionForm([TextInput::make('name')->required()->maxLength(150)])
                ->createOptionUsing(function (array $data): int {
                    Gate::authorize('create', StockReceipt::class);

                    return Supplier::create(['name' => $data['name']])->getKey();
                }),
            TextInput::make('reference_number')->required()->ascii()->maxLength(64),
            DateTimePicker::make('received_at')->label('Received at (Tashkent)')
                ->timezone('Asia/Tashkent')->default(fn () => now())->required(),
            Repeater::make('items')->label('Receipt lines')->minItems(1)->maxItems(100)
                ->schema([
                    Select::make('product_variant_id')->label('Variant SKU')
                        ->searchable()
                        ->getSearchResultsUsing(fn (string $search) => ProductVariant::query()
                            ->where(fn ($query) => $query->where('sku', 'like', $search.'%')->orWhere('barcode', $search))
                            ->orderBy('sku')->limit(50)->pluck('sku', 'id'))
                        ->getOptionLabelUsing(fn ($value) => ProductVariant::whereKey($value)->value('sku'))
                        ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                        ->required()->exists('product_variants', 'id'),
                    TextInput::make('quantity')->required()->integer()->minValue(1)->maxValue(2147483647),
                    TextInput::make('unit_cost')->required()->inputMode('decimal')
                        ->regex('/\A[0-9]{1,12}(?:\.[0-9]{1,6})?\z/'),
                ])->columns(3)->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('reference_number'),
            TextEntry::make('supplier.name')->label('Supplier'),
            TextEntry::make('receiver.name')->label('Received by'),
            TextEntry::make('received_at')->dateTime(timezone: 'Asia/Tashkent'),
            TextEntry::make('status')->formatStateUsing(fn (StockReceiptStatus $state) => $state->name),
            TextEntry::make('total_cost'),
            RepeatableEntry::make('items')->label('Receipt lines')->schema([
                TextEntry::make('productVariant.sku')->label('SKU'),
                TextEntry::make('quantity'),
                TextEntry::make('unit_cost'),
            ])->columns(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('reference_number')->searchable(),
            TextColumn::make('supplier.name')->label('Supplier')->searchable(),
            TextColumn::make('received_at')->dateTime(timezone: 'Asia/Tashkent')->sortable(),
            TextColumn::make('status')->formatStateUsing(fn (StockReceiptStatus $state) => $state->name),
            TextColumn::make('total_cost'),
        ])->defaultSort('received_at', 'desc')->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockReceipts::route('/'),
            'create' => CreateStockReceipt::route('/create'),
            'view' => ViewStockReceipt::route('/{record}'),
        ];
    }
}
