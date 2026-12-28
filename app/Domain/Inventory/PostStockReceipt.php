<?php

namespace App\Domain\Inventory;

use App\Enums\StockMovementType;
use App\Enums\StockReceiptStatus;
use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\StockReceipt;
use App\Models\StockReceiptItem;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class PostStockReceipt
{
    public function post(User $actor, array $input): StockReceipt
    {
        Gate::forUser($actor)->authorize('create', StockReceipt::class);

        $data = Validator::make($input, [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'reference_number' => ['required', 'string', 'ascii', 'max:64'],
            'received_at' => ['required', 'date_format:Y-m-d H:i:s'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*' => ['required', 'array:product_variant_id,quantity,unit_cost'],
            'items.*.product_variant_id' => ['required', 'integer', 'distinct', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'items.*.unit_cost' => ['required', 'regex:/\A[0-9]{1,12}(?:\.[0-9]{1,6})?\z/'],
        ])->validate();

        $total = BigDecimal::zero();
        foreach ($data['items'] as $line) {
            $total = $total->plus(BigDecimal::of($line['unit_cost'])->multipliedBy($line['quantity']));
        }

        $total = $total->toScale(2, RoundingMode::HalfUp);
        if ($total->isGreaterThan('9999999999999999.99')) {
            throw ValidationException::withMessages(['items' => 'The receipt total exceeds the supported amount.']);
        }

        try {
            return DB::transaction(function () use ($actor, $data, $total): StockReceipt {
                $receipt = new StockReceipt;
                $receipt->forceFill([
                    'supplier_id' => $data['supplier_id'],
                    'reference_number' => $data['reference_number'],
                    'received_by' => $actor->getKey(),
                    'received_at' => $data['received_at'],
                    'status' => StockReceiptStatus::Received,
                    'total_cost' => (string) $total,
                ])->save();

                $lines = collect($data['items'])->sortBy(fn (array $line): int => (int) $line['product_variant_id']);
                foreach ($lines as $key => $line) {
                    $this->receiveLine($receipt, $line, (string) $key);
                }

                return $receipt;
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            if (! str_contains($exception->errorInfo[2] ?? '', 'uq_receipt_supplier_reference')) {
                throw $exception;
            }

            throw ValidationException::withMessages(['reference_number' => 'This supplier already has a receipt with that reference.']);
        }
    }

    private function receiveLine(StockReceipt $receipt, array $line, string $key): void
    {
        // Lock the variant first so first-time receipts serialize even without an inventory row.
        $variant = ProductVariant::query()->lockForUpdate()->findOrFail($line['product_variant_id']);
        $inventory = $variant->inventory()->lockForUpdate()->first() ?? new Inventory;
        $oldQuantity = $inventory->quantity ?? 0;
        $newQuantity = $oldQuantity + (int) $line['quantity'];

        if ($newQuantity > 4294967295) {
            throw ValidationException::withMessages(["items.{$key}.quantity" => 'The resulting stock quantity exceeds the supported limit.']);
        }

        $newAverage = BigDecimal::of($inventory->average_cost ?? '0')->multipliedBy($oldQuantity)
            ->plus(BigDecimal::of($line['unit_cost'])->multipliedBy($line['quantity']))
            ->dividedBy($newQuantity, 6, RoundingMode::HalfUp);

        $inventory->forceFill([
            'product_variant_id' => $variant->getKey(),
            'quantity' => $newQuantity,
            'average_cost' => (string) $newAverage,
        ])->save();

        $item = new StockReceiptItem;
        $item->forceFill([
            'stock_receipt_id' => $receipt->getKey(),
            'product_variant_id' => $variant->getKey(),
            'quantity' => $line['quantity'],
            'unit_cost' => $line['unit_cost'],
        ])->save();

        $movement = new StockMovement;
        $movement->reference()->associate($item);
        $movement->forceFill([
            'product_variant_id' => $variant->getKey(),
            'type' => StockMovementType::Receipt,
            'quantity_change' => $line['quantity'],
            'unit_cost' => $line['unit_cost'],
            'user_id' => $receipt->received_by,
            'occurred_at' => $receipt->received_at,
        ])->save();
    }
}
