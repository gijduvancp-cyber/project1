@extends('store.layout')
@section('title','Sevimlilar')
@section('content')
<h1>Sevimlilar</h1>
<div data-wishlist data-url="{{ route('store.wishlist') }}">
<div class="product-grid">@forelse($products as $product) @include('store.card') @empty <p class="empty">Saqlangan mahsulotlar yo‘q.</p> @endforelse</div>
</div>
<a href="{{ route('store.catalog') }}">Katalogni ko‘rish →</a>
@endsection
