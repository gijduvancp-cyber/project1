<?php

namespace App\Filament\Resources\Sales;

use App\Domain\Orders\PlaceOrder;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateSale extends CreateRecord
{
    protected static string $resource = SaleResource::class;

    protected static ?string $title = 'Kassa';

    protected static bool $canCreateAnother = false;

    public static function draftRequestId(): string
    {
        if (! session()->has('cashier.sale_request_id')) {
            session()->put('cashier.sale_request_id', (string) Str::uuid());
        }

        return session('cashier.sale_request_id');
    }

    public function mount(): void
    {
        SaleResource::authorizeCreate();
        if (request()->boolean('new')) {
            session()->forget('cashier.sale_request_id');
        } elseif ($uuid = session('cashier.sale_request_id')) {
            $existing = Order::byUuid($uuid)->where('created_by', Filament::auth()->id())->first();
            if ($existing) {
                $this->redirect(SaleResource::getUrl('view', ['record' => $existing]));

                return;
            }
        }

        parent::mount();
    }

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
