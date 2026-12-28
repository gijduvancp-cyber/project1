<?php

namespace Tests\Feature;

use App\Enums\OrderPaymentStatus;
use App\Enums\PaymentStatus;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class OnlinePaymentTest extends TestCase
{
    private function checkout(string $provider): Order
    {
        config([
            'payments.payme.merchant_id' => 'fixture-merchant',
            'payments.payme.key' => 'fixture-key',
            'payments.click.merchant_id' => '10',
            'payments.click.service_id' => '20',
            'payments.click.secret_key' => 'fixture-click',
            'payments.click.callback_ips' => '127.0.0.1',
        ]);
        $customer = User::factory()->create();
        $customer->assignRole(Role::findByName('customer', 'web'));
        $this->actingAs($customer, 'customer');
        $variant = ProductVariant::factory()->create(['price_override' => '12000.50']);
        $variant->productColor->product()->update(['is_active' => true, 'is_published' => true]);
        Inventory::factory()->for($variant, 'productVariant')->create(['quantity' => 5]);
        $this->post('/cart', ['variant' => $variant->id, 'quantity' => 1])->assertRedirect('/cart');
        $this->post('/checkout', [
            'recipient_name' => 'Payment fixture', 'phone' => '+998900000001',
            'region' => 'Test', 'district' => 'Test', 'address' => 'Test', 'payment_method' => $provider,
        ])->assertRedirect();
        $order = $customer->customerOrders()->sole();
        $this->post("/account/orders/{$order->order_number}/pay/{$provider}")->assertStatus(303);
        self::assertSame(OrderPaymentStatus::Pending, $order->fresh()->payment_status);

        return $order;
    }

    private function payme(string $method, array $params, bool $valid = true)
    {
        return $this->postJson('/api/payments/payme', ['id' => 1, 'method' => $method, 'params' => $params], [
            'Authorization' => 'Basic '.base64_encode('Paycom:'.($valid ? 'fixture-key' : 'invalid')),
        ]);
    }

    public function test_payme_auth_amount_ordering_replays_and_atomic_confirmation(): void
    {
        $order = $this->checkout('payme');
        $identity = ['id' => str_repeat('a', 24)];
        $create = $identity + ['time' => now()->getTimestampMs(), 'account' => ['order_id' => $order->order_number]];
        $this->payme('PerformTransaction', $identity)->assertJsonPath('error.code', -31003);
        $this->payme('CreateTransaction', $create + ['amount' => 1200050], false)->assertJsonPath('error.code', -32504);
        $this->payme('CreateTransaction', $create + ['amount' => 1200051])->assertJsonPath('error.code', -31001);
        $first = $this->payme('CreateTransaction', $create + ['amount' => 1200050])->assertJsonPath('result.state', 1);
        $this->payme('CreateTransaction', $create + ['amount' => 1200050])->assertExactJson($first->json());

        $event = 'eloquent.updating: '.Order::class;
        Event::listen($event, static function (): never {
            throw new RuntimeException('Simulated order write failure');
        });
        try {
            $this->payme('PerformTransaction', $identity)->assertStatus(500);
        } finally {
            Event::forget($event);
        }
        self::assertSame(PaymentStatus::Pending, $order->payments()->sole()->status);
        $this->payme('CheckTransaction', $identity)->assertJsonPath('result.state', 1);
        $first = $this->payme('PerformTransaction', $identity)->assertJsonPath('result.state', 2);
        $this->payme('PerformTransaction', $identity)->assertExactJson($first->json());
        $this->payme('CancelTransaction', $identity + ['reason' => 1])->assertJsonPath('error.code', -31007);
        self::assertSame(OrderPaymentStatus::Paid, $order->fresh()->payment_status);
        self::assertSame(PaymentStatus::Succeeded, $order->payments()->sole()->status);
    }

    public function test_payme_pending_cancellation_is_repeatable_and_statement_includes_it(): void
    {
        $order = $this->checkout('payme');
        $identity = ['id' => str_repeat('b', 24)];
        $time = now()->getTimestampMs();
        $this->payme('CreateTransaction', $identity + [
            'time' => $time, 'account' => ['order_id' => $order->order_number], 'amount' => 1200050,
        ])->assertJsonPath('result.state', 1);

        $cancel = $this->payme('CancelTransaction', $identity + ['reason' => 4])->assertJsonPath('result.state', -1);
        $this->payme('CancelTransaction', $identity + ['reason' => 4])->assertExactJson($cancel->json());
        $this->payme('PerformTransaction', $identity)->assertJsonPath('error.code', -31008);
        $this->payme('GetStatement', ['from' => $time, 'to' => $time])
            ->assertJsonFragment(['id' => $identity['id'], 'state' => -1]);
        self::assertSame(OrderPaymentStatus::Unpaid, $order->fresh()->payment_status);
        self::assertSame(PaymentStatus::Cancelled, $order->payments()->sole()->status);
    }

    private function click(Order $order, string $phase, array $overrides = [], bool $valid = true)
    {
        $data = $overrides + [
            'click_trans_id' => '550', 'service_id' => '20', 'merchant_trans_id' => $order->order_number,
            'click_paydoc_id' => '551', 'amount' => '12000.50', 'action' => $phase === 'prepare' ? '0' : '1',
            'sign_time' => now()->format('Y-m-d H:i:s'), 'error' => '0',
        ];
        $data['sign_string'] = md5($data['click_trans_id'].$data['service_id'].($valid ? 'fixture-click' : 'invalid').
            $data['merchant_trans_id'].($data['merchant_prepare_id'] ?? '').$data['amount'].$data['action'].$data['sign_time']);

        return $this->post('/api/payments/click/'.$phase, $data);
    }

    public function test_click_duplicate_prepare_failed_completion_and_ownership(): void
    {
        $order = $this->checkout('click');
        $other = User::factory()->create();
        $other->assignRole(Role::findByName('customer', 'web'));
        $this->actingAs($other, 'customer')->post("/account/orders/{$order->order_number}/pay/click")->assertNotFound();
        $this->click($order, 'complete', ['merchant_prepare_id' => '1'])->assertJsonPath('error', -6);
        $this->click($order, 'prepare', valid: false)->assertJsonPath('error', -1);
        $this->click($order, 'prepare', ['amount' => '12000.51'])->assertJsonPath('error', -2);
        $first = $this->click($order, 'prepare')->assertJsonPath('error', 0);
        $this->click($order, 'prepare')->assertExactJson($first->json());
        $identity = ['merchant_prepare_id' => (string) $first->json('merchant_prepare_id')];
        $this->click($order, 'complete', $identity + ['error' => '-9'])->assertJsonPath('error', -9);
        $this->click($order, 'complete', $identity)->assertJsonPath('error', -9);
        self::assertSame(OrderPaymentStatus::Unpaid, $order->fresh()->payment_status);
        self::assertSame(PaymentStatus::Failed, $order->payments()->sole()->status);
    }

    public function test_click_retries_success_and_rejects_completion_after_stock_expiry(): void
    {
        $order = $this->checkout('click');
        $first = $this->click($order, 'prepare')->assertJsonPath('error', 0);
        $identity = ['merchant_prepare_id' => (string) $first->json('merchant_prepare_id')];
        $this->travel(13)->hours();
        $this->click($order, 'complete', $identity)->assertJsonPath('error', -8);
        self::assertSame(OrderPaymentStatus::Pending, $order->fresh()->payment_status);
        $this->travelBack();
        $paid = $this->click($order, 'complete', $identity)->assertJsonPath('error', 0);
        $this->click($order, 'complete', $identity)->assertExactJson($paid->json());
        self::assertSame(OrderPaymentStatus::Paid, $order->fresh()->payment_status);
    }
}
