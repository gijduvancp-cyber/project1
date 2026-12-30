<?php

namespace App\Domain\Orders;

use App\Domain\Payments\PaymentOrder;
use App\Domain\Pos\PosAccess;
use App\Domain\Pos\Shifts;
use App\Enums\OrderPaymentCondition;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StockMovementType;
use App\Enums\StockReservationStatus;
use App\Models\Cart;
use App\Models\CashierSession;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PlaceOrder
{
    public function __construct(private ReservationExpiry $expiry) {}

    public function sell(User $actor, array $input): Order
    {
        abort_unless(PosAccess::sell($actor), 403);
        $data = Validator::make($input, [
            'method' => 'required|integer|in:1,2',
            'request_id' => 'required|uuid',
            'shift_id' => 'required|integer|min:1',
            'expected_total' => ['required_if:method,2', 'nullable', 'regex:'.Shifts::MONEY],
            'tender' => ['nullable', 'regex:'.Shifts::MONEY],
            'card_collected' => 'required_if:method,2|accepted_if:method,2',
        ])->validate();
        $lines = $this->validateLines($input['items'] ?? []);
        $method = PaymentMethod::from((int) $data['method']);

        try {
            return DB::transaction(function () use ($actor, $lines, $method, $data): Order {
                // Serialize submissions by cashier, including replays after a shift closes.
                User::lockForUpdate()->findOrFail($actor->id);
                $existing = Order::byUuid($data['request_id'])->lockForUpdate()->first();
                if ($existing) {
                    $stored = $existing->items()->pluck('quantity', 'product_variant_id')->map(fn ($value) => (int) $value)->sortKeys()->all();
                    $requested = collect($lines)->mapWithKeys(fn ($line) => [(int) $line['product_variant_id'] => (int) $line['quantity']])->sortKeys()->all();
                    if ($existing->source !== OrderSource::Pos || $existing->created_by !== $actor->id
                        || $existing->cashier_session_id !== (int) $data['shift_id'] || $stored !== $requested
                        || ($existing->payments()->exists() && ! $existing->payments()->where('method', $method)->exists())
                        || (isset($data['expected_total']) && ! BigDecimal::of($existing->total)->isEqualTo($data['expected_total']))) {
                        throw ValidationException::withMessages(['request_id' => 'Bu so‘rov raqami boshqa savdoga tegishli.']);
                    }

                    return $existing;
                }

                $shift = $actor->cashierSessions()->open()->lockForUpdate()->find($data['shift_id']);
                if (! $shift || ! $shift->cashRegister()->where('is_active', true)->exists()
                    || ! $shift->posDevice()->where('is_active', true)->exists()) {
                    throw ValidationException::withMessages(['shift_id' => 'Faol kassada o‘z smenangizni oching.']);
                }

                return $this->place($lines, $actor, $method, shift: $shift, paymentInput: $data);
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            if (! str_contains($exception->getMessage(), 'uq_order_uuid')) {
                throw $exception;
            }

            throw ValidationException::withMessages(['request_id' => 'Bu so‘rov raqami ishlatilgan.']);
        }
    }

    public function checkout(string $token, array $input, ?User $customer = null): Order
    {
        $contact = Validator::make($input, [
            'recipient_name' => 'required|string|max:150',
            'phone' => ['required', 'string', 'regex:/\A\+[1-9][0-9]{6,14}\z/'],
            'region' => 'required|string|max:100',
            'district' => 'required|string|max:100',
            'address' => 'required|string|max:500',
        ])->validate();

        $provider = Validator::make($input, ['payment_method' => 'sometimes|in:cod,payme,click'])->validate()['payment_method'] ?? 'cod';
        if ($provider !== 'cod' && (! $customer || ! PaymentOrder::enabled($provider))) {
            throw ValidationException::withMessages(['payment_method' => 'Bu to‘lov usuli hozir mavjud emas.']);
        }

        return DB::transaction(function () use ($token, $contact, $customer, $provider): Order {
            $cart = Cart::where('session_token', $token)->lockForUpdate()->first();
            $lines = $this->validateLines($cart?->items()->get(['product_variant_id', 'quantity'])->toArray() ?? []);
            $order = $this->place($lines, null, null, $customer, $provider);
            $order->delivery()->create($contact);
            $cart->items()->delete();

            return $order;
        }, 3);
    }

    private function validateLines(array $lines): array
    {
        return Validator::make(['items' => $lines], [
            'items' => 'required|array|min:1|max:50',
            'items.*.product_variant_id' => 'required|integer|distinct|exists:product_variants,id',
            'items.*.quantity' => 'required|integer|min:1|max:2147483647',
        ])->validate()['items'];
    }

    private function place(array $lines, ?User $actor, ?PaymentMethod $method, ?User $customer = null, string $provider = 'cod', ?CashierSession $shift = null, array $paymentInput = []): Order
    {
        $sale = $actor !== null;
        // Catalog writers lock products before editing prices and variants.
        $ids = ProductVariant::whereKey(array_column($lines, 'product_variant_id'))
            ->join('product_colors', 'product_colors.id', '=', 'product_variants.product_color_id')
            ->pluck('product_colors.product_id')->unique()->sort();
        $products = Product::whereKey($ids->all())->orderBy('id')->lockForUpdate()->with('category')->get()->keyBy('id');
        $now = now('UTC');
        $prepared = [];
        $pools = [];
        $requestedByPool = [];
        $subtotal = BigDecimal::zero();
        $discountTotal = BigDecimal::zero();

        foreach (collect($lines)->sortBy(fn (array $line) => (int) $line['product_variant_id']) as $key => $line) {
            $variant = ProductVariant::with(['productColor.color', 'size'])->lockForUpdate()->findOrFail($line['product_variant_id']);
            $product = $products[$variant->productColor->product_id];
            $poolId = $variant->pool_variant_id;
            if (! array_key_exists($poolId, $pools)) {
                $pools[$poolId] = $variant->inventory()->lockForUpdate()->first();
                if ($pools[$poolId]) {
                    $this->expiry->releaseLocked($pools[$poolId]);
                }
            }
            $inventory = $pools[$poolId];
            $quantity = (int) $line['quantity'];
            $requestedByPool[$poolId] = ($requestedByPool[$poolId] ?? 0) + $quantity;
            if (! $product->is_active || (! $sale && (! $product->is_published || ! $product->category?->is_active)) || ! $variant->is_active ||
                ! $inventory || $inventory->available_quantity < $requestedByPool[$poolId]) {
                throw ValidationException::withMessages(["items.{$key}.quantity" => "{$variant->sku} uchun sotish mumkin bo‘lgan qoldiq yetarli emas."]);
            }

            $price = BigDecimal::of($variant->price_override ?? $product->base_price);
            $discount = $product->discounts()->where('is_active', true)->where('starts_at', '<=', $now)
                ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', $now))
                ->orderByDesc('starts_at')->orderByDesc('id')->lockForUpdate()->first();
            $gross = $price->multipliedBy($quantity);
            $deduction = OrderPricing::discount($price, $quantity, $discount);
            $subtotal = $subtotal->plus($gross);
            $discountTotal = $discountTotal->plus($deduction);
            $prepared[] = [$inventory, [
                'product_variant_id' => $variant->id,
                'product_name' => $product->name,
                'color_name' => $variant->productColor->color->name,
                'size_name' => $variant->size->name,
                'sku' => $variant->sku,
                'quantity' => $quantity,
                'unit_price' => (string) $price,
                'unit_cost' => $inventory->average_cost,
                'discount_amount' => (string) $deduction,
                'total' => (string) $gross->minus($deduction),
            ]];
        }

        if ($subtotal->isGreaterThan('9999999999999999.99')) {
            throw ValidationException::withMessages(['items' => 'Buyurtma summasi ruxsat etilgan chegaradan oshdi.']);
        }
        $total = $subtotal->minus($discountTotal);
        if ($provider !== 'cod' && $total->isZero()) {
            throw ValidationException::withMessages(['payment_method' => 'Nol summali buyurtma uchun yetkazilganda naqd usulini tanlang.']);
        }
        if ($sale && isset($paymentInput['expected_total']) && ! $total->isEqualTo($paymentInput['expected_total'])) {
            throw ValidationException::withMessages(['expected_total' => 'Narx o‘zgardi. Summani qayta tekshiring.']);
        }
        if ($method === PaymentMethod::Cash && isset($paymentInput['tender']) && $total->isGreaterThan($paymentInput['tender'])) {
            throw ValidationException::withMessages(['tender' => 'Olingan naqd pul yetarli emas.']);
        }
        $status = $sale ? OrderStatus::Completed : OrderStatus::Pending;
        $order = new Order;
        $order->forceFill([
            'uuid' => $paymentInput['request_id'] ?? null,
            'cashier_session_id' => $shift?->id,
            'order_number' => 'ORD-'.Str::ulid(),
            'customer_id' => $customer?->id,
            'created_by' => $actor?->id,
            'source' => $sale ? OrderSource::Pos : OrderSource::Website,
            'status' => $status,
            'payment_condition' => $sale ? OrderPaymentCondition::InStore : ($provider === 'cod' ? OrderPaymentCondition::CashOnDelivery : OrderPaymentCondition::Prepaid),
            'payment_status' => $sale ? OrderPaymentStatus::Paid : OrderPaymentStatus::Pending,
            'subtotal' => (string) $subtotal,
            'discount_total' => (string) $discountTotal,
            'total' => (string) $total,
            'sold_at' => $sale ? $now : null,
            'occurred_at' => $now,
        ])->save();
        $order->statusHistories()->create(['new_status' => $status, 'changed_by' => $actor?->id]);

        $ttl = $sale ? 0 : ($provider === 'cod' ? max(1, (int) (Setting::where('key', 'inventory.reservation.cod_minutes')->value('value') ?? 60)) : 720);
        foreach ($prepared as $index => [$inventory, $line]) {
            $item = $order->items()->make();
            $item->forceFill($line + ['line_number' => $index + 1])->save();

            if ($sale) {
                $inventory->quantity -= $item->quantity;
                $movement = new StockMovement;
                $movement->reference()->associate($item);
                $movement->forceFill([
                    'product_variant_id' => $item->product_variant_id,
                    'type' => StockMovementType::Sale,
                    'quantity_change' => -$item->quantity,
                    'unit_cost' => $item->unit_cost,
                    'user_id' => $actor->id,
                    'occurred_at' => $now,
                ])->save();
            } else {
                $inventory->reserved_quantity += $item->quantity;
                $item->reservations()->make()->forceFill([
                    'product_variant_id' => $item->product_variant_id,
                    'quantity' => $item->quantity,
                    'expires_at' => $now->copy()->addMinutes($ttl),
                    'status' => StockReservationStatus::Active,
                ])->save();
            }
            $inventory->save();
        }

        if ($sale && $total->isGreaterThan(0)) {
            $payment = new Payment;
            $payment->forceFill([
                'order_id' => $order->id,
                'method' => $method,
                'cashier_session_id' => $shift->id,
                'amount' => (string) $total,
                'status' => PaymentStatus::Succeeded,
                'paid_at' => $now,
            ])->save();
        }

        if (! $sale && $provider !== 'cod' && $total->isGreaterThan(0)) {
            (new Payment)->forceFill([
                'order_id' => $order->id,
                'method' => $provider === 'payme' ? PaymentMethod::Payme : PaymentMethod::Click,
                'amount' => (string) $total,
                'status' => PaymentStatus::Pending,
            ])->save();
        }

        return $order;
    }
}
