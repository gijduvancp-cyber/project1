<?php

namespace App\Http\Controllers;

use App\Domain\Payments\PaymentOrder;
use App\Enums\PaymentMethod;
use App\Enums\PaymentProvider;
use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class PaymeController
{
    public function __invoke(Request $request): JsonResponse
    {
        $body = json_decode($request->getContent(), true);
        $id = $body['id'] ?? null;
        $key = config('payments.payme.key');
        $credentials = 'Basic '.base64_encode(config('payments.payme.login').':'.$key);

        try {
            $result = match (true) {
                ! $key || ! hash_equals($credentials, (string) $request->header('Authorization')) => -32504,
                ! is_int($id) || ! is_string($body['method'] ?? null) || ! is_array($body['params'] ?? null) => -32600,
                default => DB::transaction(fn () => $this->dispatch($body['method'], $body['params']), 3),
            };
        } catch (UniqueConstraintViolationException) {
            $result = -31008;
        }

        if (is_int($result)) {
            $message = match ($result) {
                -31001 => 'Incorrect amount',
                -31003 => 'Transaction not found',
                -31050 => 'Order not found',
                default => 'Operation unavailable',
            };

            return response()->json(['id' => is_int($id) ? $id : null, 'error' => [
                'code' => $result,
                'message' => $result === -31050 ? ['en' => $message, 'uz' => 'Buyurtma topilmadi', 'ru' => 'Заказ не найден'] : $message,
                'data' => $result === -31050 ? 'order_id' : null,
            ]]);
        }

        return response()->json(['id' => $id, 'result' => $result]);
    }

    private function dispatch(string $method, array $params): array|int
    {
        $transactions = PaymentTransaction::where('provider', PaymentProvider::Payme);
        if ($method === 'GetStatement') {
            if (! is_int($params['from'] ?? null) || ! is_int($params['to'] ?? null) || $params['from'] > $params['to']) {
                return -32602;
            }

            return ['transactions' => $transactions->whereBetween(DB::raw("CAST(metadata->>'$.time' AS UNSIGNED)"), [$params['from'], $params['to']])
                ->orderByRaw("CAST(metadata->>'$.time' AS UNSIGNED)")->orderBy('id')->get()->map(
                    fn (PaymentTransaction $transaction) => ['id' => $transaction->external_transaction_id] + $transaction->metadata,
                )->all()];
        }

        if (! in_array($method, ['CheckPerformTransaction', 'CreateTransaction', 'PerformTransaction', 'CancelTransaction', 'CheckTransaction'], true)) {
            return -32601;
        }

        $external = $params['id'] ?? null;
        if ($method !== 'CheckPerformTransaction' && (! is_string($external) || ! preg_match('/\A[a-zA-Z0-9]{24}\z/', $external))) {
            return -32602;
        }

        $transaction = null;
        $create = $method === 'CreateTransaction';
        if ($create || $method === 'CheckPerformTransaction') {
            $reference = $params['account']['order_id'] ?? null;
            $order = is_string($reference) ? Order::where('order_number', $reference)->lockForUpdate()->first() : null;
            if (! $order) {
                return -31050;
            }
            if (! is_int($params['amount'] ?? null) || (string) $params['amount'] !== PaymentOrder::minorUnits($order->total)) {
                return -31001;
            }
            if ($create && ($transaction = (clone $transactions)->where('external_transaction_id', $external)->first())) {
                $record = $transaction->metadata;

                return $record['account']['order_id'] === $reference && $record['time'] === ($params['time'] ?? null)
                    ? array_intersect_key($record, array_flip(['create_time', 'transaction', 'state'])) : -31008;
            }
            if (! PaymentOrder::eligible($order, PaymentMethod::Payme)) {
                return -31008;
            }
            if (! $create) {
                return ['allow' => true];
            }

            $time = $params['time'] ?? null;
            if (! is_int($time) || $time > now()->getTimestampMs() + 300000 || $time <= now()->getTimestampMs() - 43200000) {
                return -31008;
            }

            $transaction = PaymentOrder::prepare($order, PaymentMethod::Payme, PaymentProvider::Payme, $external, [
                'time' => $time, 'amount' => $params['amount'], 'account' => ['order_id' => $reference],
            ]);

            return $transaction ? array_intersect_key($transaction->metadata, array_flip(['create_time', 'transaction', 'state'])) : -31008;
        }

        $transaction = $transactions->where('external_transaction_id', $external)->first();
        if (! $transaction) {
            return -31003;
        }
        [$order, $payment, $transaction] = PaymentOrder::lock($transaction);
        $record = $transaction->metadata;

        if ($method === 'CheckTransaction') {
            return array_diff_key($record, array_flip(['time', 'amount', 'account']));
        }

        if ($method === 'PerformTransaction') {
            if ($record['state'] === 1) {
                if ($record['time'] <= now()->getTimestampMs() - 43200000) {
                    PaymentOrder::close($order, $payment, $transaction, 4);

                    return -31008;
                }
                if (! PaymentOrder::settle($order, $payment, $transaction)) {
                    return -31008;
                }
                $record = $transaction->metadata;
            }

            return $record['state'] === 2 ? array_intersect_key($record, array_flip(['transaction', 'perform_time', 'state'])) : -31008;
        }

        if ($record['state'] === 2) {
            return -31007;
        }
        if ($record['state'] === 1) {
            if (! is_int($params['reason'] ?? null)) {
                return -32602;
            }
            PaymentOrder::close($order, $payment, $transaction, $params['reason']);
        }

        return array_intersect_key($transaction->metadata, array_flip(['transaction', 'cancel_time', 'state']));
    }
}
