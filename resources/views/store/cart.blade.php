@extends('store.layout')
@section('title', 'Cart')
@section('content')
<h1>Your cart</h1>
@if ($confirmation = session('order_confirmation'))
    <section role="status">Order {{ $confirmation['number'] }} received. {{ $confirmation['total'] }} UZS due on delivery.</section>
@endif
<div class="stack">
@forelse ($items as $item)
    <article>
        <strong>{{ $item->productVariant->productColor->product->name }}</strong>
        <p>{{ $item->productVariant->productColor->color->name }} · {{ $item->productVariant->size->name }} · {{ $lineTotals[$item->id] }} UZS estimated subtotal</p>
        <form method="post" action="{{ route('store.cart.update') }}" class="row">
            @csrf
            <input type="hidden" name="variant" value="{{ $item->product_variant_id }}">
            <label>Quantity <input type="number" name="quantity" min="0" value="{{ $item->quantity }}" required></label>
            <button>Update</button>
            <button name="quantity" value="0">Remove</button>
        </form>
    </article>
@empty
    <p>Your cart is empty. <a href="{{ route('store.home') }}">Browse products</a></p>
@endforelse
@if ($items->isNotEmpty())
    <section>
        <h2>Delivery and payment</h2>
        <p><strong>Estimated total {{ $estimate }} UZS</strong></p>
        <p>Current prices, discounts, and stock are checked when you submit. Sign in to pay online.</p>
        <form method="post" action="{{ route('store.checkout') }}">
            @csrf
            <label>Recipient <input name="recipient_name" maxlength="150" value="{{ old('recipient_name') }}" required></label>
            <label>Phone with country code <input name="phone" type="tel" maxlength="16" value="{{ old('phone') }}" required></label>
            <label>Region <input name="region" maxlength="100" value="{{ old('region') }}" required></label>
            <label>District <input name="district" maxlength="100" value="{{ old('district') }}" required></label>
            <label>Address <input name="address" maxlength="500" value="{{ old('address') }}" required></label>
            <label>Payment <select name="payment_method"><option value="cod">Cash on delivery</option>@auth('customer')@if (\App\Domain\Payments\PaymentOrder::enabled('payme'))<option value="payme">Payme</option>@endif @if (\App\Domain\Payments\PaymentOrder::enabled('click'))<option value="click">Click</option>@endif@endauth</select></label>
            <button>Submit order</button>
        </form>
    </section>
@endif
</div>
@endsection
