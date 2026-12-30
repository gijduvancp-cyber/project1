<?php

namespace App\Filament\Resources\Sales;

use App\Domain\Orders\PlaceOrder;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateSale extends CreateRecord
{
    protected static string $resource = SaleResource::class;

    protected static bool $canCreateAnother = false;

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Hisoblash')->requiresConfirmation()
            ->modalHeading('Savdoni yakunlash')
            ->modalDescription('To‘lov olinganini tekshiring. Tasdiqlansa, savdo tarixi va rang qoldig‘i yangilanadi.');
    }

    protected function handleRecordCreation(array $data): Model
    {
        $actor = Filament::auth()->user();
        try {
            return app(PlaceOrder::class)->sell($actor, $data);
        } catch (ValidationException $exception) {
            $errors = [];
            foreach ($exception->errors() as $field => $messages) {
                $errors['data.'.$field] = $messages;
            }

            throw ValidationException::withMessages($errors);
        }
    }
}
