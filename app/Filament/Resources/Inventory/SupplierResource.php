<?php

namespace App\Filament\Resources\Inventory;

use App\Filament\Support\AdminUi;
use App\Models\Supplier;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SupplierResource extends Resource
{
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $model = Supplier::class;

    protected static ?string $navigationLabel = 'Yetkazib beruvchilar';

    protected static string|\UnitEnum|null $navigationGroup = 'Ombor';

    public static function canViewAny(): bool
    {
        return AdminUi::allows('inventory.manage');
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('name')->label('Nomi')->maxLength(150)->required(), TextInput::make('phone')->label('Telefon')->maxLength(16), TextInput::make('address')->label('Manzil')->maxLength(500), Toggle::make('is_active')->label('Faol')->default(true)]);
    }

    public static function table(Table $table): Table
    {
        return $table

            ->columns([TextColumn::make('name')->label('Nomi')->searchable()->sortable(), TextColumn::make('phone')->label('Telefon'),
                IconColumn::make('is_active')->label('Faol')->boolean(), TextColumn::make('stock_receipts_count')->label('Kirimlar')->counts('stockReceipts')
                    ->url(fn (Supplier $record) => StockReceiptResource::getUrl('index', ['tableFilters' => ['supplier' => ['value' => $record->id]]]))])

            ->defaultSort('id', 'desc')
            ->recordActions([EditAction::make()->label('Tahrirlash')])->headerActions([CreateAction::make()->label('Qo‘shish')]);
    }

    public static function getPages(): array
    {
        return ['index' => ListSupplier::route('/')];
    }
}
