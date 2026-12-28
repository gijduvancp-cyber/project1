<?php

namespace App\Filament\Resources\Returns;

use App\Domain\Returns\PostSalesReturn;
use App\Enums\SalesReturnStatus;
use App\Filament\Support\AdminUi;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\SalesReturn;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class SalesReturnResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Savdo';

    protected static ?string $navigationLabel = 'Qaytarish va almashtirish';

    protected static ?string $model = SalesReturn::class;

    protected static ?string $slug = 'returns';

    protected static ?string $modelLabel = 'return';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('uuid')->default(fn () => (string) Str::uuid()),
            Select::make('order_id')->label('Dastlabki buyurtma')->required()->searchable()->live()
                ->getSearchResultsUsing(fn (string $search) => PostSalesReturn::eligibleOrders()
                    ->where('order_number', 'like', $search.'%')->limit(30)->pluck('order_number', 'id'))
                ->getOptionLabelUsing(fn ($value) => Order::whereKey($value)->value('order_number'))
                ->afterStateUpdated(fn (Set $set) => $set('items', [])),
            Select::make('type')->options([1 => 'Qaytarish', 2 => 'Almashtirish'])->default(1)->required()->live(),
            Textarea::make('reason')->label('Sabab')->required()->maxLength(255),
            Repeater::make('items')->required()->minItems(1)->maxItems(50)->schema([
                Select::make('order_item_id')->label('Dastlabki qator')
                    ->options(fn (Get $get) => OrderItem::where('order_id', $get('../../order_id'))
                        ->withSum(['returnItems as returned_quantity' => fn ($query) => $query->whereHas('salesReturn', fn ($return) => $return->where('status', SalesReturnStatus::Completed))], 'quantity')
                        ->get()->mapWithKeys(fn (OrderItem $item) => [$item->id => $item->sku.' · '.$item->product_name.
                            ' · Sotilgan: '.$item->quantity.' · Qaytarilgan: '.(int) $item->returned_quantity.
                            ' · Qolgan: '.($item->quantity - (int) $item->returned_quantity)]))
                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()->required(),
                TextInput::make('quantity')->integer()->minValue(1)->maxValue(2147483647)->required(),
                Select::make('condition')->options([1 => 'Sellable — restock', 2 => 'Unsellable — keep out of stock'])->required(),
            ])->columns(3)->columnSpanFull(),
            Select::make('replacement_variant_id')->label('Almashtirish varianti')->searchable()
                ->visible(fn (Get $get) => (int) $get('type') === 2)->required()
                ->helperText('One replacement unit per returned unit. No extra charge or payment is recorded.')
                ->getSearchResultsUsing(fn (string $search) => ProductVariant::active()->inStock()
                    ->where(fn ($query) => $query->where('sku', 'like', $search.'%')->orWhere('barcode', $search))
                    ->limit(30)->pluck('sku', 'id'))
                ->getOptionLabelUsing(fn ($value) => ProductVariant::whereKey($value)->value('sku')),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('uuid')->label('Return reference'),
            TextEntry::make('order.order_number')->label('Dastlabki buyurtma'),
            TextEntry::make('replacementOrder.order_number')->label('Replacement order')->placeholder('None'),
            TextEntry::make('type')->formatStateUsing(fn ($state) => $state->name),
            TextEntry::make('status')->formatStateUsing(fn ($state) => $state->name),
            TextEntry::make('processor.name')->label('Processed by'),
            TextEntry::make('processed_at')->dateTime(timezone: 'Asia/Tashkent'),
            TextEntry::make('reason'),
            TextEntry::make('total_amount')->label('Uncollected COD reduction'),
            RepeatableEntry::make('items')->schema([
                TextEntry::make('orderItem.sku')->label('Returned SKU'),
                TextEntry::make('quantity'),
                TextEntry::make('condition')->formatStateUsing(fn ($state) => $state->name),
                TextEntry::make('restock')->formatStateUsing(fn ($state) => $state ? 'Restocked' : 'Kept out of stock'),
            ])->columns(4)->columnSpanFull(),
            RepeatableEntry::make('replacementOrder.items')->label('Replacement items')->schema([
                TextEntry::make('sku'), TextEntry::make('product_name'), TextEntry::make('quantity'),
            ])->columns(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('order.order_number')->label('Dastlabki buyurtma')->searchable(),
            TextColumn::make('replacementOrder.order_number')->label('Replacement'),
            TextColumn::make('type')->formatStateUsing(fn ($state) => $state->name),
            TextColumn::make('processor.name')->label('Xodim'),
            AdminUi::badge('status', 'Holat'),
            TextColumn::make('processed_at')->dateTime(timezone: 'Asia/Tashkent')->sortable(),
        ])->defaultSort('processed_at', 'desc')->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListReturns::route('/'), 'create' => CreateReturn::route('/create'), 'view' => ViewReturn::route('/{record}')];
    }
}
