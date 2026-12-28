<?php

namespace App\Filament\Resources\Fulfillment;

use App\Domain\Orders\FulfillOrder;
use App\Enums\OrderPaymentCondition;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderSource;
use App\Models\Order;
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
    protected static ?string $model = Order::class;

    protected static ?string $slug = 'web-orders';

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
            TextColumn::make('delivery.recipient_name')->label('Recipient')->searchable(),
            TextColumn::make('created_at')->dateTime(timezone: 'Asia/Tashkent')->sortable(),
            TextColumn::make('total'),
            TextColumn::make('payment_status')->formatStateUsing(fn ($state) => $state->name),
            TextColumn::make('status')->formatStateUsing(fn ($state) => $state->name),
        ])->defaultSort('created_at', 'desc')->recordActions([ViewAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('order_number'),
            TextEntry::make('customer.name')->label('Customer account')->placeholder('Guest'),
            TextEntry::make('created_at')->dateTime(timezone: 'Asia/Tashkent'),
            TextEntry::make('delivery.recipient_name'), TextEntry::make('delivery.phone'), TextEntry::make('delivery.region'),
            TextEntry::make('delivery.district'), TextEntry::make('delivery.address'),
            TextEntry::make('subtotal'), TextEntry::make('discount_total'), TextEntry::make('total'),
            TextEntry::make('cash_due')->label('Cash due at delivery')
                ->visible(fn (Order $record) => $record->payment_status === OrderPaymentStatus::Pending)
                ->state(fn (Order $record) => (string) FulfillOrder::cashDue($record)),
            TextEntry::make('payment_condition')->formatStateUsing(fn () => 'Cash on delivery'),
            TextEntry::make('payment_status')->formatStateUsing(fn ($state) => $state->name),
            TextEntry::make('status')->formatStateUsing(fn ($state) => $state->name),
            TextEntry::make('delivery.status')->formatStateUsing(fn ($state) => $state->name),
            RepeatableEntry::make('items')->schema([
                TextEntry::make('product_name'), TextEntry::make('sku'), TextEntry::make('quantity'), TextEntry::make('total'),
                TextEntry::make('reservations.status')->formatStateUsing(fn ($state) => $state->name),
                TextEntry::make('reservations.expires_at')->dateTime(timezone: 'Asia/Tashkent'),
            ])->columns(3)->columnSpanFull(),
            RepeatableEntry::make('statusHistories')->schema([
                TextEntry::make('new_status')->formatStateUsing(fn ($state) => $state->name),
                TextEntry::make('changer.name')->label('Changed by')->placeholder('Checkout'),
                TextEntry::make('created_at')->dateTime(timezone: 'Asia/Tashkent'),
            ])->columns(3)->columnSpanFull(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListWebOrders::route('/'), 'view' => ViewWebOrder::route('/{record}')];
    }
}
