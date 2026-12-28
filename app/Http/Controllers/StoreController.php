<?php

namespace App\Http\Controllers;

use App\Domain\Orders\PlaceOrder;
use App\Models\Cart;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class StoreController
{
    public function catalog(Request $request): View
    {
        $this->token($request);
        $variants = ProductVariant::active()->inStock()
            ->whereHas('productColor.product', fn ($query) => $query->active()->published())
            ->with(['productColor.product', 'productColor.color', 'size', 'inventory'])
            ->orderBy('id')->paginate(24);

        return view('store.catalog', compact('variants'));
    }

    public function cart(Request $request): View
    {
        $cart = Cart::where('session_token', $this->token($request))->first();
        $items = $cart?->items()->with(['productVariant.productColor.product', 'productVariant.productColor.color', 'productVariant.size'])->get() ?? collect();

        return view('store.cart', compact('items'));
    }

    public function updateCart(Request $request): RedirectResponse
    {
        $data = $request->validate(['variant' => 'required|integer|exists:product_variants,id', 'quantity' => 'required|integer|min:0|max:2147483647']);
        $token = $this->token($request);

        DB::transaction(function () use ($data, $token): void {
            DB::table('carts')->insertOrIgnore(['session_token' => $token]);
            $cart = Cart::where('session_token', $token)->lockForUpdate()->firstOrFail();
            $items = $cart->items()->where('product_variant_id', $data['variant']);

            if ((int) $data['quantity'] === 0) {
                $items->delete();

                return;
            }

            $variant = ProductVariant::active()->inStock()
                ->whereHas('productColor.product', fn ($query) => $query->active()->published())
                ->with('inventory')->find($data['variant']);

            if (! $variant || $variant->inventory->available_quantity < (int) $data['quantity']) {
                throw ValidationException::withMessages(['quantity' => 'That quantity is no longer available.']);
            }

            $item = $items->first();
            if (! $item && $cart->items()->count() >= 50) {
                throw ValidationException::withMessages(['quantity' => 'A cart can contain at most 50 different variants.']);
            }
            ($item ?? $cart->items()->make(['product_variant_id' => $variant->id]))
                ->forceFill(['quantity' => $data['quantity']])->save();
        }, 3);

        return redirect()->route('store.cart');
    }

    public function checkout(Request $request, PlaceOrder $orders): RedirectResponse
    {
        $order = $orders->checkout($this->token($request), $request->all());

        return redirect()->route('store.cart')->with('order_confirmation', [
            'number' => $order->order_number,
            'total' => $order->total,
        ]);
    }

    private function token(Request $request): string
    {
        return $request->session()->remember('store.cart_token', fn () => Str::random(64));
    }
}
