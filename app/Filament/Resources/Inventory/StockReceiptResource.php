<?php

namespace App\Filament\Resources\Inventory;

use App\Enums\StockReceiptStatus;
use App\Filament\Support\AdminUi;
use App\Models\ProductVariant;
use App\Models\StockReceipt;
use App\Models\Supplier;
use App\Support\Presentation;
use Brick\Math\BigDecimal;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class StockReceiptResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Ombor';

    protected static ?string $navigationLabel = 'Kirimlar tarixi';

    protected static ?string $model = StockReceipt::class;

    protected static ?string $modelLabel = 'kirim';

    protected static ?string $pluralModelLabel = 'Kirimlar';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('supplier_id')->label('Yetkazib beruvchi')
                ->options(fn () => Supplier::orderBy('name')->pluck('name', 'id'))
                ->searchable()->required()->exists('suppliers', 'id')
                ->createOptionForm([TextInput::make('name')->label('Nomi')->required()->maxLength(150)])
                ->createOptionUsing(function (array $data): int {
                    Gate::authorize('create', StockReceipt::class);

                    return Supplier::create(['name' => $data['name']])->getKey();
                }),
            TextInput::make('reference_number')->label('Hujjat raqami')->required()->ascii()->maxLength(64),
            DateTimePicker::make('received_at')->label('Kirim vaqti (Toshkent)')
                ->timezone('Asia/Tashkent')->default(fn () => now())->required(),
            Repeater::make('items')->label('Kirim qatorlari')->minItems(1)->maxItems(100)
                ->schema([
                    Select::make('product_variant_id')->label('Variant (SKU)')
                        ->searchable()
                        ->getSearchResultsUsing(fn (string $search) => ProductVariant::query()
                            ->where(fn ($query) => $query->where('sku', 'like', $search.'%')->orWhere('barcode', $search)
                                ->orWhereHas('productColor.product', fn ($product) => $product->where('name', 'like', '%'.$search.'%')))
                            ->with('productColor.product')->orderBy('sku')->limit(50)->get()
                            ->mapWithKeys(fn (ProductVariant $variant) => [$variant->id => $variant->sku.' · '.$variant->productColor->product->name]))
                        ->getOptionLabelUsing(fn ($value) => ProductVariant::whereKey($value)->value('sku'))
                        ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                        ->required()->exists('product_variants', 'id'),
                    TextInput::make('quantity')->label('Miqdor')->required()->live(onBlur: true)->integer()->minValue(1)->maxValue(2147483647),
                    TextInput::make('unit_cost')->label('Birlik tannarxi')->required()->live(onBlur: true)->inputMode('decimal')
                        ->regex('/\A[0-9]{1,12}(?:\.[0-9]{1,6})?\z/'),
                    Text::make(fn (Get $get) => self::preview([$get('quantity'), $get('unit_cost')]).' UZS'),
                ])->columns(4)->columnSpanFull(),
            Text::make(function (Get $get): string {
                $total = BigDecimal::zero();
                foreach (($get('items') ?? []) as $line) {
                    $total = $total->plus(self::preview([$line['quantity'] ?? null, $line['unit_cost'] ?? null]));
                }

                return 'Taxminiy jami: '.$total.' UZS';
            }),
        ]);
    }

    private static function preview(array $line): BigDecimal
    {
        [$quantity, $cost] = $line;
        if (! preg_match('/\A[0-9]{1,10}\z/', (string) $quantity) || ! preg_match('/\A[0-9]{1,12}(?:\.[0-9]{1,6})?\z/', (string) $cost)) {
            return BigDecimal::zero();
        }

        return BigDecimal::of($cost)->multipliedBy($quantity);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('reference_number'),
            TextEntry::make('supplier.name')->label('Yetkazib beruvchi'),
            TextEntry::make('receiver.name')->label('Qabul qilgan xodim'),
            TextEntry::make('received_at')->dateTime(timezone: 'Asia/Tashkent'),
            TextEntry::make('status')->formatStateUsing(fn (StockReceiptStatus $state) => Presentation::status($state)),
            TextEntry::make('total_cost'),
            RepeatableEntry::make('items')->label('Kirim qatorlari')->schema([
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
            TextColumn::make('supplier.name')->label('Yetkazib beruvchi')->searchable(),
            TextColumn::make('received_at')->dateTime(timezone: 'Asia/Tashkent')->sortable(),
            TextColumn::make('status')->formatStateUsing(fn (StockReceiptStatus $state) => Presentation::status($state)),
            TextColumn::make('total_cost'),
        ])->filters([
            SelectFilter::make('supplier')->label('Yetkazib beruvchi')->relationship('supplier', 'name')->searchable(),
            AdminUi::dates('stock_receipts.received_at'),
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
