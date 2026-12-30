<?php

namespace App\Filament\Resources\Sales;

use App\Domain\Orders\OrderPricing;
use App\Domain\Pos\Shifts;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Filament\Support\AdminUi;
use App\Models\Order;
use App\Models\PosDevice;
use App\Models\ProductVariant;
use App\Support\Presentation;
use Brick\Math\BigDecimal;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Livewire\Component;

class SaleResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Savdo';

    protected static ?string $navigationLabel = 'Savdolar tarixi';

    protected static ?string $model = Order::class;

    protected static ?string $slug = 'sales';

    protected static ?string $modelLabel = 'savdo';

    protected static ?string $pluralModelLabel = 'Savdolar';

    public static function getEloquentQuery(): Builder
    {
        $actor = Filament::auth()->user();

        return parent::getEloquentQuery()->where(function (Builder $query) use ($actor): void {
            $query->where('source', OrderSource::Pos)->whereNotNull('sold_at');
            if ($actor?->can('orders.manage') && ! $actor->hasRole('cashier')) {
                $query->orWhere(fn (Builder $web) => $web->where('source', OrderSource::Website)
                    ->whereNotNull('sold_at')->whereIn('status', [OrderStatus::Shipped, OrderStatus::Completed,
                        OrderStatus::PartiallyReturned, OrderStatus::Returned]));
            } else {
                $query->where('created_by', $actor?->id ?? 0);
            }
        });
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('request_id')->default(fn () => (string) Str::uuid()),
            Select::make('shift_id')->label('Ochiq smena')->options(fn () => Filament::auth()->user()?->cashierSessions()
                ->open()->with('cashRegister')->get()->mapWithKeys(fn ($shift) => [$shift->id => $shift->cashRegister->name.' #'.$shift->id]))
                ->default(fn () => Filament::auth()->user()?->cashierSessions()->open()->value('id'))->required(),
            Actions::make([
                Action::make('openShift')->label('Smena ochish')->schema([
                    Select::make('device')->label('Kassa qurilmasi')->options(fn () => PosDevice::where('is_active', true)
                        ->whereHas('cashRegister', fn ($query) => $query->where('is_active', true))
                        ->with('cashRegister')->get()->mapWithKeys(fn ($device) => [$device->id => $device->cashRegister->name.' · '.$device->name]))
                        ->required(),
                    TextInput::make('cash')->label('Boshlang‘ich naqd pul (UZS)')->required()->regex(Shifts::MONEY),
                ])->action(function (array $data, Component $livewire): void {
                    app(Shifts::class)->open(Filament::auth()->user(), (int) $data['device'], $data['cash']);
                    $livewire->redirect(self::getUrl('create'));
                }),
            ]),
            Select::make('method')->label('To‘lov usuli')->options([1 => 'Naqd', 2 => 'Karta (terminal)'])->required()->in([1, 2])->live(),
            TextInput::make('tender')->label('Olingan naqd pul (UZS)')->inputMode('decimal')->regex(Shifts::MONEY)
                ->visible(fn (Get $get) => (int) $get('method') === 1),
            TextInput::make('expected_total')->label('Terminalda olingan summa (UZS)')
                ->visible(fn (Get $get) => (int) $get('method') === 2)->required(),
            Checkbox::make('card_collected')->label('Terminalda to‘lov tasdiqlangan')
                ->visible(fn (Get $get) => (int) $get('method') === 2),
            Repeater::make('items')->minItems(1)->maxItems(50)->schema([
                Select::make('product_variant_id')->label('Variant')->searchable()->live()
                    ->getSearchResultsUsing(fn (string $search) => ProductVariant::active()
                        ->whereHas('productColor.product', fn ($query) => $query->active())
                        ->where(fn ($query) => $query->where('barcode', $search)->orWhere('sku', 'like', $search.'%')
                            ->orWhereHas('productColor.product', fn ($product) => $product->where('name', 'like', '%'.$search.'%')))
                        ->with(['productColor.product', 'productColor.color', 'size'])->limit(30)->get()
                        ->mapWithKeys(fn (ProductVariant $variant) => [$variant->id => $variant->productColor->product->name.' · '.$variant->productColor->color->name.' · '.$variant->size->name.' · '.$variant->barcode]))
                    ->getOptionLabelUsing(function ($value): ?string {
                        $variant = ProductVariant::with(['productColor.product', 'productColor.color', 'size'])->find($value);

                        return $variant ? $variant->productColor->product->name.' · '.$variant->productColor->color->name.' · '.$variant->size->name : null;
                    })
                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()->required()->exists('product_variants', 'id'),
                TextInput::make('quantity')->integer()->minValue(1)->maxValue(2147483647)->default(1)->required()->live(onBlur: true),
                Text::make(function (Get $get): string {
                    $variant = ProductVariant::with('productColor.product')->find($get('product_variant_id'));
                    if (! $variant) {
                        return '';
                    }

                    $quantity = max(1, min(2147483647, (int) $get('quantity')));
                    $price = BigDecimal::of($variant->effective_base_price);
                    $discount = $variant->productColor->product->discounts()->currentlyActive()->orderByDesc('starts_at')->orderByDesc('id')->first();

                    return $price->multipliedBy($quantity)->minus(OrderPricing::discount($price, $quantity, $discount)).' UZS · taxminiy qator summasi';
                }),
            ])->columns(2)->columnSpanFull(),
            Text::make(function (Get $get): string {
                $total = BigDecimal::zero();
                foreach ($get('items') ?? [] as $line) {
                    $variant = ProductVariant::with('productColor.product')->find($line['product_variant_id'] ?? null);
                    if (! $variant || ! isset($line['quantity']) || (int) $line['quantity'] < 1) {
                        continue;
                    }
                    $price = BigDecimal::of($variant->effective_base_price);
                    $discount = $variant->productColor->product->discounts()->currentlyActive()->first();
                    $total = $total->plus($price->multipliedBy($line['quantity'])->minus(OrderPricing::discount($price, (int) $line['quantity'], $discount)));
                }

                return 'Taxminiy jami: '.$total.' UZS. Yakunlashda qoldiq va narx qayta tekshiriladi.';
            }),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('order_number'),
            TextEntry::make('sold_at')->dateTime(timezone: 'Asia/Tashkent'),
            TextEntry::make('creator.name')->label('Yozgan xodim'),
            TextEntry::make('total'),
            TextEntry::make('payment_status')->formatStateUsing(fn ($state) => Presentation::status($state)),
            TextEntry::make('payments.method')->formatStateUsing(fn (PaymentMethod $state) => Presentation::status($state)),
            RepeatableEntry::make('items')->schema([
                TextEntry::make('product_name'), TextEntry::make('sku'), TextEntry::make('quantity'),
                TextEntry::make('unit_price'), TextEntry::make('discount_amount'), TextEntry::make('total'),
            ])->columns(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('order_number')->searchable(),
            AdminUi::badge('source', 'Kanal'),
            TextColumn::make('customer.name')->label('Mijoz')->searchable(),
            TextColumn::make('creator.name')->label('Xodim')->searchable(),
            AdminUi::badge('payments.method', 'To‘lov usuli'),
            AdminUi::badge('payment_status', 'To‘lov holati'),
            AdminUi::badge('status', 'Savdo holati'),
            TextColumn::make('sold_at')->dateTime(timezone: 'Asia/Tashkent')->sortable(),
            TextColumn::make('total')->label('Jami')->formatStateUsing(fn ($state) => $state === null ? null : Presentation::money($state))->sortable(),
        ])->filters([
            AdminUi::filter('payment_status', 'To‘lov holati', OrderPaymentStatus::class),
            AdminUi::filter('status', 'Savdo holati', OrderStatus::class),
            AdminUi::dates('orders.sold_at'),
        ])->defaultSort('sold_at', 'desc')->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSales::route('/'),
            'create' => CreateSale::route('/create'),
            'view' => ViewSale::route('/{record}'),
        ];
    }
}
