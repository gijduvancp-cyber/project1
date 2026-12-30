<?php

namespace App\Http\Controllers;

use App\Domain\Orders\OrderPricing;
use App\Domain\Orders\PlaceOrder;
use App\Enums\OrderPaymentCondition;
use App\Models\Cart;
use App\Models\ProductVariant;
use Brick\Math\BigDecimal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class StoreController
{
    public function cart(Request $request): View
    {
        $cart = Cart::where('session_token', $this->token($request))->first();
        $items = $cart?->items()->with([
            'productVariant.inventory',
            'productVariant.productColor.product.category',
            'productVariant.productColor.images' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('sort_order')->limit(1),
            'productVariant.productColor.product.discounts' => fn ($query) => $query->currentlyActive()->orderByDesc('starts_at')->orderByDesc('id'),
            'productVariant.productColor.color',
            'productVariant.size',
        ])->get() ?? collect();
        $lineTotals = [];
        $colorRequested = $items->groupBy(fn ($item) => $item->productVariant->pool_variant_id)
            ->map(fn ($lines) => $lines->sum('quantity'));
        $estimate = BigDecimal::zero()->toScale(2);
        foreach ($items as $item) {
            $variant = $item->productVariant;
            $price = BigDecimal::of($variant->effective_base_price);
            $discount = $variant->productColor->product->discounts->first();
            $lineTotals[$item->id] = $price->multipliedBy($item->quantity)
                ->minus(OrderPricing::discount($price, $item->quantity, $discount));
            $estimate = $estimate->plus($lineTotals[$item->id]);
        }

        return view('store.cart', compact('items', 'lineTotals', 'estimate', 'colorRequested'));
    }

    public function updateCart(Request $request): RedirectResponse
    {
        $data = $request->validate(['variant' => 'required|integer|exists:product_variants,id', 'quantity' => 'required|integer|min:0|max:2147483647']);
        $token = $this->token($request);

        DB::transaction(function () use ($data, $token, $request): void {
            DB::table('carts')->insertOrIgnore(['session_token' => $token]);
            $cart = Cart::where('session_token', $token)->lockForUpdate()->firstOrFail();
            $items = $cart->items()->where('product_variant_id', $data['variant']);

            if ((int) $data['quantity'] === 0) {
                $items->delete();

                return;
            }

            $variant = ProductVariant::active()->inStock()
                ->whereHas('productColor.product', fn ($query) => $query->active()->published()->whereHas('category', fn ($category) => $category->where('is_active', true)))
                ->with('inventory')->find($data['variant']);

            $item = $items->first();
            $quantity = (int) $data['quantity'] + ($request->input('from_product') === '1' ? ($item?->quantity ?? 0) : 0);

            $otherInColor = $variant ? $cart->items()->where('product_variant_id', '!=', $variant->id)
                ->whereHas('productVariant', fn ($query) => $query->where('pool_variant_id', $variant->pool_variant_id))
                ->sum('quantity') : 0;
            if (! $variant || $quantity > 2147483647 || $variant->inventory->available_quantity < $quantity + $otherInColor) {
                throw ValidationException::withMessages(['quantity' => 'So‘ralgan jami miqdor endi mavjud emas. Savatni ochib miqdorni kamaytiring.']);
            }

            if (! $item && $cart->items()->count() >= 50) {
                throw ValidationException::withMessages(['quantity' => 'Savatga ko‘pi bilan 50 xil variant qo‘shish mumkin.']);
            }
            ($item ?? $cart->items()->make(['product_variant_id' => $variant->id]))
                ->forceFill(['quantity' => $quantity])->save();
        }, 3);

        if ($request->input('from_product') === '1') {
            $variant = ProductVariant::with('productColor.product')->findOrFail($data['variant']);

            return redirect()->route('store.product', ['slug' => $variant->productColor->product->slug, 'variant' => $variant->id, 'color' => $variant->product_color_id])
                ->with('store_status', 'Mahsulot savatga qo‘shildi.');
        }

        return redirect()->route('store.cart');
    }

    public function checkout(Request $request, PlaceOrder $orders): RedirectResponse
    {
        $customer = Auth::guard('customer')->user();
        abort_if($customer && (! $customer->is_active || ! $customer->hasRole('customer', 'web')), 403);
        $order = $orders->checkout($this->token($request), $request->all(), $customer);

        if ($order->payment_condition === OrderPaymentCondition::Prepaid) {
            return redirect()->route('customer.order', $order->order_number);
        }

        return redirect()->route('store.cart')->with('order_confirmation', [
            'number' => $order->order_number,
            'total' => $order->total,
            'items' => $order->items()->get(['product_name', 'color_name', 'size_name', 'quantity'])->toArray(),
        ]);
    }

    private function token(Request $request): string
    {
        return $request->session()->remember('store.cart_token', fn () => Str::random(64));
    }
}
