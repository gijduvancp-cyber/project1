<?php

namespace App\Http\Controllers;

use App\Domain\Payments\PaymentOrder;
use App\Enums\PaymentMethod;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class StartPaymentController
{
    public function __invoke(string $number, string $provider): RedirectResponse
    {
        $url = DB::transaction(function () use ($number, $provider): string {
            $order = Order::whereBelongsTo(Auth::guard('customer')->user(), 'customer')
                ->where('order_number', $number)->lockForUpdate()->firstOrFail();
            abort_unless(PaymentOrder::enabled($provider), 404);
            $method = $provider === 'payme' ? PaymentMethod::Payme : PaymentMethod::Click;
            $payment = PaymentOrder::eligible($order, $method);
            abort_unless($payment, 409, 'Buyurtma hozir to‘lov uchun ochiq emas. Buyurtma sahifasidagi holatni tekshiring.');
            $return = route('customer.order', $number);

            if ($method === PaymentMethod::Payme) {
                $merchant = config('payments.payme.merchant_id');
                $amount = PaymentOrder::minorUnits($payment->amount);

                return rtrim(config('payments.payme.checkout_url'), '/').'/'.base64_encode("m={$merchant};ac.order_id={$number};a={$amount};c={$return}");
            }

            return config('payments.click.checkout_url').'?'.http_build_query([
                'service_id' => config('payments.click.service_id'),
                'merchant_id' => config('payments.click.merchant_id'),
                'amount' => $payment->amount,
                'transaction_param' => $number,
                'return_url' => $return,
            ], '', '&', PHP_QUERY_RFC3986);
        }, 3);

        return redirect()->away($url, 303);
    }
}
