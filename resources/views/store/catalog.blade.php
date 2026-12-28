@extends('store.layout')
@section('title', 'Catalog')
@section('content')
<h1>Shop the catalog</h1>
<div class="grid">
    @forelse ($variants as $variant)
        <article>
            @if ($image = $variant->productColor->images->first())
                <img src="{{ Storage::disk(config('catalog.image_disk'))->url($image->path) }}" alt="{{ $image->alt_text ?? '' }}" loading="lazy">
            @endif
            <h2>{{ $variant->productColor->product->name }}</h2>
            <p>{{ $variant->productColor->color->name }} · {{ $variant->size->name }}</p>
            <p>{{ $variant->effective_base_price }} UZS base price</p>
            <form method="post" action="{{ route('store.cart.update') }}">
                @csrf
                <input type="hidden" name="variant" value="{{ $variant->id }}">
                <label>Quantity <input type="number" name="quantity" min="1" max="{{ $variant->inventory->available_quantity }}" value="1" required></label>
                <button>Add to cart</button>
            </form>
        </article>
    @empty
        <p>There are no available variants right now.</p>
    @endforelse
</div>
<p class="row">
    @if ($variants->previousPageUrl()) <a href="{{ $variants->previousPageUrl() }}">Previous page</a> @endif
    @if ($variants->nextPageUrl()) <a href="{{ $variants->nextPageUrl() }}">Next page</a> @endif
</p>
@endsection
