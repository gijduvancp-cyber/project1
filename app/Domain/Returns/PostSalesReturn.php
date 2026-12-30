<?php

namespace App\Domain\Returns;

use App\Domain\Operations\Audit;
use App\Domain\Orders\OrderPricing;
use App\Domain\Orders\ReservationExpiry;
use App\Enums\OrderPaymentCondition;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\ReturnItemCondition;
use App\Enums\SalesReturnStatus;
use App\Enums\SalesReturnType;
use App\Enums\StockMovementType;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ReturnItem;
use App\Models\SalesReturn;
use App\Models\StockMovement;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PostSalesReturn
{
    public function __construct(private ReservationExpiry $expiry) {}

    public static function eligibleOrders(): Builder
    {
        return Order::query()->whereNotNull('sold_at')
            ->whereIn('status', [OrderStatus::Shipped, OrderStatus::Completed, OrderStatus::PartiallyReturned]);
    }

    public function post(User $actor, array $input): SalesReturn
    {
        Gate::forUser($actor)->authorize('create', SalesReturn::class);

        $data = Validator::make($input, [
            'uuid' => 'required|uuid',
            'order_id' => 'required|integer|exists:orders,id',
            'type' => 'required|integer|in:1,2',
            'reason' => 'required|string|max:255',
            'items' => 'required|array|min:1|max:50',
            'items.*.order_item_id' => 'required|integer|distinct',
            'items.*.quantity' => 'required|integer|min:1|max:2147483647',
            'items.*.condition' => 'required|integer|in:1,2',
            'replacement_variant_id' => 'exclude_unless:type,2|required|integer|exists:product_variants,id',
        ])->validate();

        try {
            return DB::transaction(fn () => $this->record($actor, $data), 3);
        } catch (UniqueConstraintViolationException $exception) {
            if (! str_contains($exception->errorInfo[2] ?? '', 'uq_return_uuid')) {
                throw $exception;
            }

            throw ValidationException::withMessages(['items' => 'Bu qaytarim avval yozilgan.']);
        }
    }

    private function record(User $actor, array $data): SalesReturn
    {
        $order = Order::query()->lockForUpdate()->findOrFail($data['order_id']);
        if (SalesReturn::byUuid($data['uuid'])->exists()) {
            $this->reject('items', 'Bu qaytarim avval yozilgan.');
        }
        if (! self::eligibleOrders()->whereKey($order->id)->exists()) {
            $this->reject('order_id', 'Qaytariladigan donalari qolgan jo‘natilgan yoki yakunlangan buyurtmani tanlang.');
        }

        $type = SalesReturnType::from((int) $data['type']);
        $items = $order->items()->get()->keyBy('id');
        $previous = ReturnItem::where('order_id', $order->id)->whereHas('salesReturn', fn ($query) => $query->where('status', SalesReturnStatus::Completed))
            ->with('salesReturn')->get()->groupBy('order_item_id');
        $lines = [];
        $quantity = 0;
        $value = BigDecimal::zero();
        $variantIds = [];
        foreach ($data['items'] as $key => $line) {
            $item = $items->get((int) $line['order_item_id']);
            $prior = $previous->get((int) $line['order_item_id'], collect());
            $received = (int) $line['quantity'];
            if (! $item || $received > $item->quantity - $prior->sum('quantity')) {
                $this->reject("items.{$key}.quantity", 'Miqdor qaytarish mumkin bo‘lgan donalardan oshdi.');
            }

            $credit = BigDecimal::zero();
            if ($type === SalesReturnType::Return && $order->status === OrderStatus::Shipped &&
                $order->payment_condition === OrderPaymentCondition::CashOnDelivery) {
                // Allocate cents cumulatively so split returns sum to the original net line total.
                $alreadyCredited = $prior->filter(fn (ReturnItem $line) => $line->salesReturn->type === SalesReturnType::Return);
                $priorUnits = $alreadyCredited->sum('quantity');
                $priorValue = $alreadyCredited->reduce(fn (BigDecimal $sum, ReturnItem $line) => $sum->plus($line->refund_amount), BigDecimal::zero());
                $credit = BigDecimal::of($item->total)->multipliedBy($priorUnits + $received)
                    ->dividedBy($item->quantity, 2, RoundingMode::HalfUp)->minus($priorValue);
            }

            $lines[] = [$item, $received, ReturnItemCondition::from((int) $line['condition']), $credit];
            $variantIds[] = $item->product_variant_id;
            $quantity += $received;
            $value = $value->plus($credit);
        }

        $replacementId = isset($data['replacement_variant_id']) ? (int) $data['replacement_variant_id'] : null;
        if ($replacementId !== null && (in_array($replacementId, $variantIds, true) || $quantity > 2147483647)) {
            $this->reject('replacement_variant_id', 'Boshqa variant va mos miqdorni tanlang.');
        }

        if ($replacementId !== null) {
            $variantIds[] = $replacementId;
        }
        $variantIds = array_unique($variantIds);
        sort($variantIds, SORT_NUMERIC);
        $replacementProduct = $replacementId === null ? null : Product::whereKey(
            ProductVariant::with('productColor')->findOrFail($replacementId)->productColor->product_id
        )->lockForUpdate()->firstOrFail();
        $variants = [];
        $balances = [];
        $pools = [];
        foreach ($variantIds as $id) {
            $variants[$id] = ProductVariant::query()->lockForUpdate()->findOrFail($id);
            $poolId = $variants[$id]->pool_variant_id;
            $balances[$id] = $pools[$poolId] ??= $variants[$id]->inventory()->lockForUpdate()->first();
        }

        $now = now('UTC');
        $replacement = $replacementId === null ? null
            : $this->replace($actor, $order, $variants[$replacementId], $balances[$replacementId], $quantity, $now);

        $return = new SalesReturn;
        $return->forceFill([
            'uuid' => $data['uuid'],
            'order_id' => $order->id,
            'replacement_order_id' => $replacement?->id,
            'processed_by' => $actor->id,
            'type' => $type,
            'reason' => $data['reason'],
            'status' => SalesReturnStatus::Completed,
            'total_amount' => (string) $value,
            'processed_at' => $now,
        ])->save();

        foreach ($lines as [$item, $received, $condition, $credit]) {
            $restock = $condition === ReturnItemCondition::Saleable;
            $line = $return->items()->make();
            $line->forceFill([
                'order_id' => $order->id,
                'order_item_id' => $item->id,
                'quantity' => $received,
                'condition' => $condition,
                'restock' => $restock,
                'refund_amount' => (string) $credit,
            ])->save();

            if ($restock) {
                $id = $item->product_variant_id;
                $balance = $balances[$id] ??= new Inventory;
                $old = $balance->quantity ?? 0;
                if ($old + $received > 4294967295) {
                    $this->reject('items', 'Omborga qaytarish qoldiq chegarasidan oshadi.');
                }

                $average = $item->unit_cost !== null && ($old === 0 || $balance->average_cost !== null)
                    ? (string) BigDecimal::of($balance->average_cost ?? '0')->multipliedBy($old)
                        ->plus(BigDecimal::of($item->unit_cost)->multipliedBy($received))
                        ->dividedBy($old + $received, 6, RoundingMode::HalfUp)
                    : null;
                $balance->forceFill([
                    'product_variant_id' => $variants[$id]->pool_variant_id,
                    'quantity' => $old + $received,
                    'average_cost' => $average,
                ])->save();
                $this->movement($line, $actor, $id, $received, $item->unit_cost, StockMovementType::Return, $now);
            }
        }

        if ($replacement && $replacementProduct) {
            $base = BigDecimal::of($variants[$replacementId]->price_override ?? $replacementProduct->base_price);
            $discount = $replacementProduct->discounts()->currentlyActive()
                ->orderByDesc('starts_at')->orderByDesc('id')->lockForUpdate()->first();
            $replacementValue = $base->multipliedBy($quantity)->minus(OrderPricing::discount($base, $quantity, $discount));
            Audit::record($actor, 'exchange.quoted', $return, after: [
                'replacement' => $replacement->id, 'replacement_value' => (string) $replacementValue,
            ]);
        }
        $returned = $previous->flatten(1)->sum('quantity') + $quantity;
        $target = $returned === $items->sum('quantity') ? OrderStatus::Returned : OrderStatus::PartiallyReturned;
        // A dispatched COD order must remain deliverable so staff can settle the remaining amount.
        $changed = $order->status !== OrderStatus::Shipped && $order->status !== $target;
        $order->statusHistories()->create([
            'old_status' => $order->status,
            'new_status' => $changed ? $target : $order->status,
            'changed_by' => $actor->id,
            'notes' => 'Posted '.strtolower($type->name).' '.$return->uuid,
        ]);
        if ($changed) {
            $order->status = $target;
            $order->save();
        }

        return $return;
    }

    private function replace(User $actor, Order $original, ProductVariant $variant, ?Inventory $balance, int $quantity, \DateTimeInterface $now): Order
    {
        if ($balance) {
            $this->expiry->releaseLocked($balance);
        }
        $variant->load(['productColor.product', 'productColor.color', 'size']);
        $product = $variant->productColor->product;
        if (! $variant->is_active || ! $product->is_active || ! $balance || $balance->available_quantity < $quantity) {
            $this->reject('replacement_variant_id', 'Almashtiruv varianti uchun mavjud qoldiq yetarli emas.');
        }

        $replacement = new Order;
        $replacement->forceFill([
            'order_number' => 'EX-'.Str::ulid(), 'customer_id' => $original->customer_id,
            'created_by' => $actor->id, 'source' => OrderSource::Admin, 'status' => OrderStatus::Completed,
            'payment_condition' => OrderPaymentCondition::InStore, 'payment_status' => OrderPaymentStatus::Paid,
            'subtotal' => '0', 'total' => '0', 'sold_at' => $now, 'occurred_at' => $now,
            'notes' => 'No-charge replacement for '.$original->order_number,
        ])->save();
        $item = $replacement->items()->make();
        $item->forceFill([
            'line_number' => 1, 'product_variant_id' => $variant->id, 'sku' => $variant->sku,
            'product_name' => $product->name, 'color_name' => $variant->productColor->color->name,
            'size_name' => $variant->size->name, 'quantity' => $quantity, 'unit_price' => '0',
            'unit_cost' => $balance->average_cost, 'total' => '0',
        ])->save();
        $balance->quantity -= $quantity;
        $balance->save();
        $this->movement($item, $actor, $variant->id, -$quantity, $item->unit_cost, StockMovementType::Sale, $now);
        $replacement->statusHistories()->create(['new_status' => OrderStatus::Completed, 'changed_by' => $actor->id]);

        return $replacement;
    }

    private function movement(Model $line, User $actor, int $id, int $change, ?string $cost, StockMovementType $type, \DateTimeInterface $now): void
    {
        $movement = new StockMovement;
        $movement->reference()->associate($line);
        $movement->forceFill([
            'product_variant_id' => $id, 'quantity_change' => $change, 'unit_cost' => $cost,
            'type' => $type, 'user_id' => $actor->id, 'occurred_at' => $now,
        ])->save();
    }

    private function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
