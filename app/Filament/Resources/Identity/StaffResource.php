<?php

namespace App\Filament\Resources\Identity;

use App\Filament\Support\AdminUi;
use App\Models\User;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StaffResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationLabel = 'Xodimlar';

    protected static string|\UnitEnum|null $navigationGroup = 'Foydalanuvchilar';

    public static function canViewAny(): bool
    {
        return AdminUi::allows('users.manage');
    }

    protected static ?string $slug = 'staff';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('roles')->whereHas('roles', fn (Builder $query) => $query->where('name', '!=', 'customer')->where('guard_name', 'web'));
    }

    public static function table(Table $table): Table
    {
        return $table

            ->columns([TextColumn::make('name')->label('Ism')->searchable()->sortable(), TextColumn::make('email')->label(__('ui.fields.email', locale: 'uz'))->searchable(),
                IconColumn::make('is_active')->label('Faol')->boolean(), TextColumn::make('roles.name')->label('Rollar')->badge()])

            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ListStaff::route('/')];
    }
}
