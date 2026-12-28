<?php

namespace App\Filament\Resources\Fulfillment;

use App\Domain\Orders\FulfillOrder;
use App\Enums\OrderPaymentCondition;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Filament\Support\AdminUi;
use App\Models\Order;
use App\Support\Presentation;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class WebOrderResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Savdo';

    protected static ?string $navigationLabel = 'Buyurtmalar';

    protected static ?string $model = Order::class;

    protected static ?string $slug = 'web-orders';

    protected static ?string $modelLabel = 'buyurtma';

    protected static ?string $pluralModelLabel = 'Buyurtmalar';

    public static function getViewAnyAuthorizationResponse(): Response
    {
        return Gate::inspect('viewFulfillment', Order::class);
    }

    public static function getViewAuthorizationResponse(Model $record): Response
    {
        return Gate::inspect('manageFulfillment', $record);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('source', OrderSource::Website)
            ->whereIn('payment_condition', [OrderPaymentCondition::CashOnDelivery, OrderPaymentCondition::Prepaid]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('order_number')->searchable(),
            TextColumn::make('delivery.recipient_name')->label('Qabul qiluvchi')->searchable(),
            TextColumn::make('created_at')->dateTime(timezone: 'Asia/Tashkent')->sortable(),
            TextColumn::make('total')->label('Jami')->formatStateUsing(fn ($state) => $state === null ? null : Presentation::money($state))->sortable(),
            AdminUi::badge('payment_status', 'To‘lov holati'),
            AdminUi::badge('status', 'Buyurtma holati'),
        ])->filters([
            AdminUi::filter('status', 'Buyurtma holati', OrderStatus::class),
            AdminUi::filter('payment_status', 'To‘lov holati', OrderPaymentStatus::class),
            AdminUi::filter('payment_condition', 'To‘lov sharti', OrderPaymentCondition::class),
            AdminUi::dates('orders.created_at'),
        ])->defaultSort('created_at', 'desc')->recordActions([ViewAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('order_number'),
            TextEntry::make('customer.name')->label('Mijoz hisobi')->placeholder('Mehmon'),
            TextEntry::make('created_at')->dateTime(timezone: 'Asia/Tashkent'),
            TextEntry::make('delivery.recipient_name'), TextEntry::make('delivery.phone'), TextEntry::make('delivery.region'),
            TextEntry::make('delivery.district'), TextEntry::make('delivery.address'),
            TextEntry::make('subtotal'), TextEntry::make('discount_total'), TextEntry::make('total'),
            TextEntry::make('cash_due')->label('Yetkazilganda olinadigan naqd')
                ->visible(fn (Order $record) => $record->payment_condition === OrderPaymentCondition::CashOnDelivery && $record->payment_status === OrderPaymentStatus::Pending)
                ->state(fn (Order $record) => (string) FulfillOrder::cashDue($record)),
            TextEntry::make('payment_condition')->formatStateUsing(fn ($state) => AdminUi::label($state)),
            TextEntry::make('payment_status')->formatStateUsing(fn ($state) => Presentation::status($state)),
            TextEntry::make('status')->formatStateUsing(fn ($state) => Presentation::status($state)),
            TextEntry::make('delivery.status')->formatStateUsing(fn ($state) => Presentation::status($state)),
            RepeatableEntry::make('items')->schema([
                TextEntry::make('product_name'), TextEntry::make('sku'), TextEntry::make('quantity'), TextEntry::make('unit_price')->formatStateUsing(fn ($state) => $state === null ? null : Presentation::money($state)), TextEntry::make('discount_amount')->formatStateUsing(fn ($state) => $state === null ? null : Presentation::money($state)), TextEntry::make('total')->formatStateUsing(fn ($state) => $state === null ? null : Presentation::money($state)),
                TextEntry::make('reservations.status')->formatStateUsing(fn ($state) => Presentation::status($state)),
                TextEntry::make('reservations.expires_at')->dateTime(timezone: 'Asia/Tashkent'),
            ])->columns(3)->columnSpanFull(),
            RepeatableEntry::make('payments')->label('To‘lovlar')->schema([
                TextEntry::make('method')->formatStateUsing(fn ($state) => AdminUi::label($state)),
                TextEntry::make('status')->formatStateUsing(fn ($state) => AdminUi::label($state)),
                TextEntry::make('amount')->formatStateUsing(fn ($state) => $state === null ? null : Presentation::money($state)),
            ])->columns(3)->columnSpanFull(),
            RepeatableEntry::make('statusHistories')->schema([
                TextEntry::make('new_status')->formatStateUsing(fn ($state) => Presentation::status($state)),
                TextEntry::make('changer.name')->label('O‘zgartirgan xodim')->placeholder('Buyurtma berish'),
                TextEntry::make('created_at')->dateTime(timezone: 'Asia/Tashkent'),
            ])->columns(3)->columnSpanFull(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListWebOrders::route('/'), 'view' => ViewWebOrder::route('/{record}')];
    }
}
