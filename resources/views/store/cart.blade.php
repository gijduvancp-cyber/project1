@extends('store.layout')
@section('title','Savat')
@section('content')
@php
    $money = \App\Domain\Storefront\PublicCatalog::money(...);
@endphp
<div class="page-intro"><p class="eyebrow">XARIDINGIZ</p><h1>Savat</h1><p>Tanlangan mahsulotlarni tekshirib, buyurtmani rasmiylashtiring.</p></div>
@if ($confirmation = session('order_confirmation'))
<section class="notice" role="status">
<h2>Buyurtma qabul qilindi</h2><p>{{ $confirmation['number'] }} · Yetkazilganda naqd to‘lov · {{ $money($confirmation['total']) }}</p>
<ul>@foreach($confirmation['items'] ?? [] as $line)<li>{{ $line['product_name'] }} · {{ $line['color_name'] }} · {{ $line['size_name'] }} × {{ $line['quantity'] }}</li>@endforeach</ul>
@auth('customer')<a href="{{ route('customer.order',$confirmation['number']) }}">Buyurtmani ko‘rish</a>@endauth
<a href="{{ route('store.catalog') }}">Xaridni davom ettirish</a>
</section>
@endif
<div class="checkout-grid">
<div class="stack">
@forelse($items as $item)
@php
    $variant = $item->productVariant;
    $product = $variant->productColor->product;
    $available = $variant->is_active && $product->is_active && $product->is_published && $product->category?->is_active
        && ($variant->inventory?->available_quantity ?? 0) >= $colorRequested[$variant->pool_variant_id];
    $image = $variant->productColor->images->first();
@endphp
<article class="panel line">
<div class="media">@if($image && $product->is_active && $product->is_published)<img loading="lazy" src="{{ Storage::disk(config('catalog.image_disk'))->url($image->path) }}" alt="">@else <span>Rasm yo‘q</span>@endif</div>
<div><h2>{{ $product->is_active && $product->is_published ? $product->name : 'Mavjud bo‘lmagan mahsulot' }}</h2>
@if($product->is_active && $product->is_published)<p>{{ $variant->productColor->color->name }} · {{ $variant->size->name }} · {{ $money((string) $lineTotals[$item->id]) }}</p>@endif
@if(!$available)<p class="errors">Tanlangan miqdor mavjud emas. Miqdorni kamaytiring yoki mahsulotni olib tashlang.</p>@endif
<form method="post" action="{{ route('store.cart.update') }}" class="row">@csrf
<input type="hidden" name="variant" value="{{ $item->product_variant_id }}">
<label>Miqdor<input type="number" name="quantity" min="1" max="2147483647" value="{{ $item->quantity }}" required></label><button>Yangilash</button></form>
<form method="post" action="{{ route('store.cart.update') }}">@csrf<input type="hidden" name="variant" value="{{ $item->product_variant_id }}"><button class="secondary" name="quantity" value="0">Olib tashlash</button></form></div>
</article>
@empty <div class="empty cart-empty"><span aria-hidden="true">✳</span><h2>Savatingiz bo‘sh</h2><p>Yoqtirgan mahsulotlaringizni tanlang va shu yerda ko‘ring.</p><a class="button" href="{{ route('store.catalog') }}">Katalogni ko‘rish</a></div>
@endforelse
</div>
@if ($items->isNotEmpty())
<section class="panel">
<h2>Buyurtma berish</h2>
<p><strong>Taxminiy jami {{ $money((string) $estimate) }}</strong></p>
<p class="muted">Savat qoldiqni band qilmaydi. Buyurtma yuborilganda narx va miqdor qayta tekshiriladi. Xato chiqsa, savatdagi miqdorni tahrirlab qayta urinib ko‘ring.</p>
<form method="post" data-submit-once action="{{ route('store.checkout') }}">@csrf
<label>Qabul qiluvchi<input autocomplete="name" name="recipient_name" maxlength="150" value="{{ old('recipient_name', auth('customer')->user()?->name) }}" required></label>
<label>Telefon, davlat kodi bilan<input autocomplete="tel" name="phone" type="tel" maxlength="16" value="{{ old('phone', auth('customer')->user()?->phone) }}" required></label>
<div class="fields"><label>Viloyat<input autocomplete="address-level1" name="region" maxlength="100" value="{{ old('region') }}" required></label>
<label>Tuman<input autocomplete="address-level2" name="district" maxlength="100" value="{{ old('district') }}" required></label></div>
<label>Manzil<input autocomplete="street-address" name="address" maxlength="500" value="{{ old('address') }}" required></label>
<label>To‘lov usuli<select name="payment_method"><option value="cod">Yetkazilganda naqd</option>
@auth('customer')
@foreach(['payme'=>'Payme','click'=>'Click'] as $provider=>$name) @if(\App\Domain\Payments\PaymentOrder::enabled($provider))
<option value="{{ $provider }}" @selected(old('payment_method')===$provider)>{{ $name }}</option>
@endif @endforeach
@endauth
</select></label>
@guest('customer') @if(\App\Domain\Payments\PaymentOrder::enabled('payme') || \App\Domain\Payments\PaymentOrder::enabled('click'))
<p><a href="{{ route('customer.login',['next'=>'cart']) }}">Payme yoki Click orqali to‘lash uchun kiring. Savatingiz saqlanadi.</a></p>
@endif @endguest
<button type="submit">Buyurtmani yuborish</button>
</form></section>
@endif
</div>
@endsection
