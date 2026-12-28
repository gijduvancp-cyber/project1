<?php

namespace App\Filament\Resources\Inventory;

use App\Domain\Inventory\PostStockReceipt;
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
        return Action::make('reviewReceipt')->label('Kirimni tasdiqlash')
            ->requiresConfirmation()
            ->modalHeading('Kirimni omborga yozish')
            ->modalDescription('Tasdiqlangandan so‘ng kirim ombor qoldig‘i va tannarxini yangilaydi.')
            ->modalSubmitActionLabel('Kirimni yozish')
            ->action(fn () => $this->create());
    }

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(PostStockReceipt::class)->post(Filament::auth()->user(), $data);
        } catch (ValidationException $exception) {
            $errors = [];
            foreach ($exception->errors() as $field => $messages) {
                $errors['data.'.$field] = $messages;
            }

            throw ValidationException::withMessages($errors);
        }
    }
}
