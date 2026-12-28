<?php

namespace App\Filament\Resources\Identity;

use App\Filament\Support\AdminUi;
use App\Models\User;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CustomerResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationLabel = 'Mijozlar';

    protected static string|\UnitEnum|null $navigationGroup = 'Foydalanuvchilar';

    public static function canViewAny(): bool
    {
        return AdminUi::allows('users.manage');
    }

    protected static ?string $slug = 'customers';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereHas('roles', fn (Builder $query) => $query->where('name', 'customer')->where('guard_name', 'web'));
    }

    public static function table(Table $table): Table
    {
        return $table

            ->columns([TextColumn::make('name')->label('Ism')->searchable()->sortable(), TextColumn::make('phone')->label('Telefon')->searchable(),
                IconColumn::make('is_active')->label('Faol')->boolean(), TextColumn::make('created_at')->label('Ro‘yxatdan o‘tgan')->dateTime(timezone: 'Asia/Tashkent')->sortable(),
                TextColumn::make('customer_orders_count')->label('Buyurtmalar')->counts('customerOrders')])

            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ListCustomer::route('/')];
    }
}
