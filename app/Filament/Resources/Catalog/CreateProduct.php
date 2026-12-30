<?php

namespace App\Filament\Resources\Catalog;

use App\Filament\Resources\Inventory\StockReceiptResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Components\Attributes\Unexposed;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    #[Unexposed]
    public function mount(): void
    {
        abort_unless(StockReceiptResource::canCreate(), 403);
        $this->redirect(StockReceiptResource::getUrl('create'));
    }

    public function create(bool $another = false): void
    {
        abort(404);
    }
}
