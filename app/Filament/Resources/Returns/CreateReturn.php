<?php

namespace App\Filament\Resources\Returns;

use App\Domain\Returns\PostSalesReturn;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateReturn extends CreateRecord
{
    protected static string $resource = SalesReturnResource::class;

    protected static bool $canCreateAnother = false;

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Qaytarim yoki almashtiruvni yozish');
    }

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(PostSalesReturn::class)->post(Filament::auth()->user(), $data);
        } catch (ValidationException $exception) {
            $errors = [];
            foreach ($exception->errors() as $field => $messages) {
                $errors['data.'.$field] = $messages;
            }

            throw ValidationException::withMessages($errors);
        }
    }
}
