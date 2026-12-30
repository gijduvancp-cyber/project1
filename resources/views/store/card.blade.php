@php
    $image = $product->productColors->flatMap->images->sortByDesc('is_primary')->first();
    $money = \App\Domain\Storefront\PublicCatalog::money(...);
@endphp
<article class="product-card" data-reveal>
<div class="card-media">
<a class="media" href="{{ route('store.product', $product->slug) }}">
@if ($image && Storage::disk(config('catalog.image_disk'))->exists($image->path))
<img src="{{ Storage::disk(config('catalog.image_disk'))->url($image->path) }}" alt="{{ $image->alt_text ?: $product->name }}" loading="lazy" width="360" height="480">
@else
<span>Rasm mavjud emas</span>
@endif
</a>
<button class="save" type="button" data-save="{{ $product->slug }}" aria-label="{{ $product->name }} — sevimlilar" aria-pressed="false"><svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M20.8 4.6a5 5 0 0 0-7.1 0L12 6.3l-1.7-1.7a5 5 0 0 0-7.1 7.1l1.7 1.7 7.1 7.1 7.1-7.1 1.7-1.7a5 5 0 0 0 0-7.1Z"/></svg></button>
@if ($product->store_price !== null && $product->store_original > $product->store_price) <span class="sale-tag">Chegirma</span> @endif
</div>
<h3><a href="{{ route('store.product', $product->slug) }}">{{ $product->name }}</a></h3>
<p class="price">@if ($product->store_price !== null) {{ $money($product->store_price) }} dan
@if ($product->store_original > $product->store_price) <del>{{ $money($product->store_original) }}</del> @endif
@else Mavjud emas @endif</p>
<div class="swatches" aria-label="Ranglar">@foreach($product->productColors->take(5) as $choice)
<span title="{{ $choice->color->name }}" @if(preg_match('/^#[0-9a-f]{6}$/i', $choice->color->hex_code ?? '')) style="--swatch:{{ $choice->color->hex_code }}" @endif>{{ $choice->color->name }}</span>
@endforeach</div>
</article>
