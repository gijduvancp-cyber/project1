<?php

namespace App\Filament\Resources\Finance;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Filament\Support\AdminUi;
use App\Models\Payment;
use App\Support\Presentation;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PaymentResource extends Resource
{
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $model = Payment::class;

    protected static ?string $navigationLabel = 'To‘lovlar';

    protected static string|\UnitEnum|null $navigationGroup = 'Moliya';

    public static function canViewAny(): bool
    {
        return AdminUi::allows('finance.view');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['order', 'transactions:id,payment_id,external_transaction_id']))
            ->columns([TextColumn::make('order.order_number')->label('Buyurtma')->searchable(),
                AdminUi::badge('method', 'Usul'), AdminUi::badge('status', 'Holat'),
                TextColumn::make('amount')->label('Summa')->formatStateUsing(fn ($state) => $state === null ? null : Presentation::money($state))->sortable(),
                TextColumn::make('paid_at')->label('To‘langan vaqt')->dateTime(timezone: 'Asia/Tashkent')->sortable(),
                TextColumn::make('transactions.external_transaction_id')->label('Provayder raqami')->limitList(3)])
            ->filters([AdminUi::filter('status', 'Holat', PaymentStatus::class), AdminUi::filter('method', 'Usul', PaymentMethod::class)])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ListPayment::route('/')];
    }
}
