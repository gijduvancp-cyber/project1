<?php

namespace App\Filament\Resources\Inventory;

use App\Domain\Inventory\ReceiveNewProduct;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateStockReceipt extends CreateRecord
{
    protected static string $resource = StockReceiptResource::class;

    protected static bool $canCreateAnother = false;

    protected function getCreateFormAction(): Action
    {
        return Action::make('reviewReceipt')->label('Mahsulot va kirimni tasdiqlash')
            ->requiresConfirmation()
            ->modalHeading('Kirimni omborga yozish')
            ->modalDescription('Yangi mahsulot va rang qoldiqlari yoziladi. Tannarx noma’lum bo‘lib qoladi.')
            ->modalSubmitActionLabel('Kirimni yozish')
            ->action(fn () => $this->create());
    }

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(ReceiveNewProduct::class)->post(Filament::auth()->user(), $data);
        } catch (ValidationException $exception) {
            $errors = [];
            foreach ($exception->errors() as $field => $messages) {
                $errors['data.'.$field] = $messages;
            }

            throw ValidationException::withMessages($errors);
        }
    }
}
