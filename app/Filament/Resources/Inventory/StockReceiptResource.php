<?php

namespace App\Filament\Resources\Inventory;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Size;
use App\Models\StockReceipt;
use App\Support\Presentation;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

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
            Hidden::make('request_id')->default(fn () => (string) Str::uuid()),
            Section::make('Mahsulot')->columns(2)->schema([
                TextInput::make('name')->label('Mahsulot nomi')->required()->maxLength(255),
                Select::make('category_id')->label('Kategoriya')->options(fn () => Category::orderBy('name')->pluck('name', 'id'))
                    ->searchable()->required()->exists('categories', 'id')
                    ->createOptionForm([TextInput::make('name')->label('Kategoriya nomi')->required()->maxLength(150)])
                    ->createOptionUsing(fn (array $data) => Category::create([
                        'name' => $data['name'], 'slug' => 'adet-'.strtolower((string) Str::ulid()), 'is_active' => true,
                    ])->id),
                Select::make('brand_id')->label('Brend (ixtiyoriy)')->options(fn () => Brand::orderBy('name')->pluck('name', 'id'))
                    ->searchable()->exists('brands', 'id')
                    ->createOptionForm([TextInput::make('name')->label('Brend nomi')->required()->maxLength(150)])
                    ->createOptionUsing(fn (array $data) => Brand::create([
                        'name' => $data['name'], 'slug' => 'adet-'.strtolower((string) Str::ulid()),
                    ])->id),
                Select::make('sizes')->label('Razmerlar')->multiple()->options(fn () => Size::orderBy('sort_order')->pluck('name', 'id'))
                    ->searchable()->required()->maxItems(30)
                    ->createOptionForm([TextInput::make('name')->label('Razmer nomi')->required()->maxLength(50)->unique('sizes', 'name')])
                    ->createOptionUsing(fn (array $data) => Size::create(['name' => $data['name']])->id),
                TextInput::make('common_price')->label('Barcha ranglar uchun narx (UZS)')->inputMode('decimal')
                    ->regex('/\A[0-9]{1,16}(?:\.[0-9]{1,2})?\z/')->live(onBlur: true),
            ]),
            Section::make('Ranglar va qoldiq')->schema([
                Repeater::make('colors')->label('Har bir rang uchun miqdor va narx')->minItems(1)->maxItems(30)
                    ->defaultItems(1)->columnSpanFull()->columns(2)->schema([
                        Select::make('color_id')->label('Rang')->options(fn () => Color::orderBy('name')->pluck('name', 'id'))
                            ->searchable()->required()->exists('colors', 'id')->disableOptionsWhenSelectedInSiblingRepeaterItems()
                            ->createOptionForm([TextInput::make('name')->label('Rang nomi')->required()->maxLength(100)->unique('colors', 'name')])
                            ->createOptionUsing(fn (array $data) => Color::create(['name' => $data['name']])->id),
                        TextInput::make('quantity')->label('Kelgan dona (rang bo‘yicha)')->integer()->minValue(1)->required()->live(onBlur: true),
                        TextInput::make('price')->label('Shu rang narxi (UZS, ixtiyoriy)')->inputMode('decimal')
                            ->regex('/\A[0-9]{1,16}(?:\.[0-9]{1,2})?\z/')->live(onBlur: true),
                        FileUpload::make('images')->label('Shu rang rasmlari')->multiple()->maxFiles(6)
                            ->disk(config('catalog.image_disk'))->directory('catalog/colors')->visibility('public')
                            ->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)
                            ->preventFilePathTampering()->imagePreviewHeight('100'),
                    ]),
            ]),
            Section::make('Tasdiqlashdan oldin')->schema([
                Text::make(function (Get $get): string {
                    $sizes = collect($get('sizes') ?? [])->map(fn ($id) => Size::whereKey($id)->value('name'))->filter()->join(', ');
                    $rows = collect($get('colors') ?? [])->map(function ($row) use ($get, $sizes): string {
                        $name = Color::whereKey($row['color_id'] ?? 0)->value('name') ?? 'Rang tanlanmagan';
                        $price = ($row['price'] ?? null) ?: ($get('common_price') ?: '—');

                        $quantity = $row['quantity'] ?? '—';

                        return "{$name}: {$sizes}; {$quantity} dona; {$price} UZS; xarid tannarxi noma’lum";
                    })->join(' | ');

                    return $rows ?: 'Rang, razmer, miqdor va narxni kiriting.';
                }),
                Text::make('Tasdiqlash yangi mahsulot, barcha razmer variantlari va rang qoldig‘ini bir kirim sifatida yozadi. Har bir rang qoldig‘i uning razmerlari o‘rtasida umumiy. Xarid tannarxi kiritilmaydi.'),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('reference_number')->label('Hujjat raqami')->placeholder('Kiritilmagan'),
            TextEntry::make('supplier.name')->label('Yetkazib beruvchi')->placeholder('Kiritilmagan'),
            TextEntry::make('receiver.name')->label('Qabul qilgan xodim'),
            TextEntry::make('received_at')->label('Kirim vaqti')->dateTime(timezone: 'Asia/Tashkent'),
            TextEntry::make('status')->formatStateUsing(fn ($state) => Presentation::status($state)),
            TextEntry::make('total_cost')->label('Xarid qiymati')->placeholder('Noma’lum'),
            RepeatableEntry::make('items')->label('Rang qoldiqlari')->schema([
                TextEntry::make('productVariant.productColor.product.name')->label('Mahsulot'),
                TextEntry::make('productVariant.productColor.color.name')->label('Rang'),
                TextEntry::make('quantity')->label('Dona'),
                TextEntry::make('unit_cost')->label('Tannarx')->placeholder('Noma’lum'),
            ])->columns(4)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('id')->label('Kirim #')->sortable(),
            TextColumn::make('items.productVariant.productColor.product.name')->label('Mahsulot'),
            TextColumn::make('receiver.name')->label('Xodim'),
            TextColumn::make('received_at')->label('Kirim vaqti')->dateTime(timezone: 'Asia/Tashkent')->sortable(),
            TextColumn::make('total_cost')->label('Xarid qiymati')->placeholder('Noma’lum'),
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
