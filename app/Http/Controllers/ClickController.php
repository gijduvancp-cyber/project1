<?php

namespace App\Http\Controllers;

use App\Domain\Payments\PaymentOrder;
use App\Enums\PaymentMethod;
use App\Enums\PaymentProvider;
use App\Models\Order;
use App\Models\PaymentTransaction;
use Brick\Math\BigDecimal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\IpUtils;

final class ClickController
{
    public function __invoke(Request $request, string $phase): JsonResponse
    {
        $data = $request->request->all();
        $complete = $phase === 'complete';
        $action = $complete ? '1' : '0';
        $required = ['click_trans_id', 'service_id', 'merchant_trans_id', 'amount', 'action', 'sign_time', 'sign_string', 'error', 'click_paydoc_id'];
        if ($complete) {
            $required[] = 'merchant_prepare_id';
        }
        foreach ($required as $field) {
            if (! is_string($data[$field] ?? null) || strlen($data[$field]) > 191) {
                return $this->reply(-8);
            }
        }

        if ($data['action'] !== $action) {
            return $this->reply(-3);
        }
        $secret = config('payments.click.secret_key');
        $ips = preg_split('/\s*,\s*/', trim((string) config('payments.click.callback_ips')), -1, PREG_SPLIT_NO_EMPTY);
        // Click's signature omits the outcome field. Require the provider's network as well.
        if (! $secret || $data['service_id'] !== (string) config('payments.click.service_id') ||
            ! IpUtils::checkIp((string) $request->ip(), $ips) ||
            ! hash_equals(md5($data['click_trans_id'].$data['service_id'].$secret.$data['merchant_trans_id'].
                ($data['merchant_prepare_id'] ?? '').$data['amount'].$action.$data['sign_time']), $data['sign_string'])) {
            return $this->reply(-1);
        }

        if (! ctype_digit($data['click_trans_id']) || strlen($data['click_trans_id']) > 18 ||
            ! ctype_digit($data['click_paydoc_id']) || ! preg_match('/\A-?\d{1,8}\z/', $data['error']) ||
            ! preg_match('/\A\d{1,16}(?:\.\d{1,2})?\z/', $data['amount'])) {
            return $this->reply(-8);
        }

        try {
            return DB::transaction(fn () => $this->process($data, $complete), 3);
        } catch (UniqueConstraintViolationException) {
            return $this->reply(-8);
        }
    }

    private function process(array $data, bool $complete): JsonResponse
    {
        $order = Order::where('order_number', $data['merchant_trans_id'])->lockForUpdate()->first();
        if (! $order) {
            return $this->reply(-5);
        }
        if (! BigDecimal::of($data['amount'])->isEqualTo($order->total)) {
            return $this->reply(-2);
        }

        $transaction = PaymentTransaction::where('provider', PaymentProvider::Click)
            ->where('external_transaction_id', $data['click_trans_id'])->first();
        if ($transaction) {
            $payment = $transaction->payment()->lockForUpdate()->firstOrFail();
            $transaction = PaymentTransaction::lockForUpdate()->findOrFail($transaction->id);
            if ((int) $payment->order_id !== (int) $order->id || $transaction->metadata['paydoc'] !== $data['click_paydoc_id'] ||
                ($complete && (string) $transaction->id !== $data['merchant_prepare_id'])) {
                return $this->reply(-6);
            }
            if ($transaction->metadata['state'] === -1) {
                return $this->reply(-9);
            }
        } elseif ($complete) {
            return $this->reply(-6);
        } elseif ((int) $data['error'] !== 0) {
            return $this->reply(-8);
        } else {
            $transaction = PaymentOrder::prepare($order, PaymentMethod::Click, PaymentProvider::Click, $data['click_trans_id'], [
                'paydoc' => $data['click_paydoc_id'],
            ]);
            if (! $transaction) {
                return $this->reply(-4);
            }
        }

        if ($complete && $transaction->metadata['state'] === 1) {
            if ((int) $data['error'] < 0) {
                PaymentOrder::close($order, $payment, $transaction, (int) $data['error'], failed: true);

                return $this->reply(-9);
            }
            if ((int) $data['error'] !== 0 || ! PaymentOrder::settle($order, $payment, $transaction)) {
                return $this->reply(-8);
            }
        }

        return $this->reply(0, [
            'click_trans_id' => (int) $data['click_trans_id'],
            'merchant_trans_id' => $data['merchant_trans_id'],
            ($complete ? 'merchant_confirm_id' : 'merchant_prepare_id') => $transaction->id,
        ]);
    }

    private function reply(int $error, array $fields = []): JsonResponse
    {
        return response()->json($fields + ['error' => $error, 'error_note' => match ($error) {
            0 => 'Success', -1 => 'Authentication failed', -2 => 'Incorrect amount', -3 => 'Unknown action',
            -4 => 'Payment unavailable', -5 => 'Order not found', -6 => 'Transaction not found',
            -9 => 'Transaction cancelled', default => 'Invalid request or state',
        }]);
    }
}
