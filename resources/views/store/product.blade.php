@extends('store.layout')
@section('title', $product->name)
@section('description', \Illuminate\Support\Str::limit(strip_tags($product->description ?? $product->name), 150))
@section('content')
@php
    $money = \App\Domain\Storefront\PublicCatalog::money(...);
@endphp
<p class="breadcrumb"><a href="{{ route('store.catalog') }}">Katalog</a> / <a href="{{ route('store.catalog',['category'=>$product->category_id]) }}">{{ $product->category->name }}</a></p>
<div class="product-detail" data-reveal>
<section aria-label="Mahsulot rasmlari">
<div class="media">
@if ($image = $color?->images->first())
<img id="product-image" src="{{ Storage::disk(config('catalog.image_disk'))->url($image->path) }}" alt="{{ $image->alt_text ?: $product->name }}">
@else <span>Bu rang uchun rasm mavjud emas</span> @endif
</div>
@if ($color?->images->count() > 1)
<div class="thumbs">@foreach($color->images as $image)
<button type="button" data-gallery="{{ Storage::disk(config('catalog.image_disk'))->url($image->path) }}" data-alt="{{ $image->alt_text ?: $product->name }}" aria-label="{{ $loop->iteration }}-rasm" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
<img src="{{ Storage::disk(config('catalog.image_disk'))->url($image->path) }}" alt="" loading="lazy"></button>
@endforeach</div>
@endif
</section>
<section class="product-info">
@if ($product->brand) <p class="eyebrow">{{ $product->brand->name }}</p> @endif
<h1>{{ $product->name }}</h1>
@if($variant)
@php
    [$regular,$price] = \App\Domain\Storefront\PublicCatalog::variantPrice($variant,$product->discounts->first(),$product->base_price);
@endphp
<p class="detail-price">{{ $money($price) }} @if($regular > $price)<del>{{ $money($regular) }}</del>@endif</p>
@endif
<h2>Rang</h2>
<p class="muted">Tanlangan rang: {{ $color?->color->name ?? '—' }}</p><div class="options">@foreach($product->productColors as $choice)
<a href="{{ route('store.product',['slug'=>$product->slug,'color'=>$choice->id]) }}" @if($color?->id===$choice->id) aria-current="true" @endif>{{ $choice->color->name }}</a>
@endforeach</div>
<h2>Razmer</h2>
@if($variant)<p class="muted">Tanlangan razmer: {{ $variant->size->name }}</p>@endif
<p class="muted">Faqat shu rangda ishlab chiqarilgan razmerlar ko‘rsatiladi. Usti chizilgan razmer vaqtincha sotuvda yo‘q.</p><div class="options">
@foreach($color?->variants->sortBy(fn($option)=>$option->size->sort_order) ?? [] as $option)
@if(($option->inventory?->available_quantity ?? 0)>0)
<a href="{{ route('store.product',['slug'=>$product->slug,'color'=>$color->id,'variant'=>$option->id]) }}" @if($variant?->id===$option->id) aria-current="true" @endif>{{ $option->size->name }}</a>
@else <span aria-disabled="true">{{ $option->size->name }} <small>mavjud emas</small></span> @endif
@endforeach</div>
@if($variant && ($variant->inventory?->available_quantity ?? 0)>0)
<form method="post" action="{{ route('store.cart.update') }}" class="purchase">@csrf
<input type="hidden" name="from_product" value="1"><input type="hidden" name="variant" value="{{ $variant->id }}">
<label>Miqdor<input type="number" name="quantity" min="1" max="2147483647" value="1" required></label>
<button>Savatga qo‘shish</button></form>
@else <p class="muted">{{ $variant ? 'Bu variant mavjud emas.' : 'Savatga qo‘shish uchun mavjud razmerni tanlang.' }}</p> @endif
<button class="secondary" type="button" data-save="{{ $product->slug }}" aria-pressed="false">Sevimlilar</button>
@if($product->description)<div class="description"><h2>Tavsif</h2><p>{{ $product->description }}</p></div>@endif
</section></div>
@if($related->isNotEmpty())<section data-reveal><div class="section-head"><div><p class="eyebrow">SIZGA YOQISHI MUMKIN</p><h2>O‘xshash mahsulotlar</h2></div></div><div class="product-grid">@foreach($related as $product) @include('store.card') @endforeach</div></section>@endif
@endsection
