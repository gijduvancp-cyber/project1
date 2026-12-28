@extends('store.layout')
@section('title', 'Bosh sahifa')
@section('content')
<section class="hero">
<div><p class="eyebrow">KIYIMLAR KATALOGI</p><h1>{{ config('storefront.name') }}</h1><a class="button" href="{{ route('store.catalog') }}">Katalogni ko‘rish</a></div>
@if ($hero = config('storefront.campaign_image')) <img src="{{ asset($hero) }}" alt=""> @endif
</section>
@if ($categories->isNotEmpty())
<section><h2>Kategoriyalar</h2><div class="category-links">@foreach($categories as $category)<a href="{{ route('store.catalog',['category'=>$category->id]) }}">{{ $category->name }} <span aria-hidden="true">→</span></a>@endforeach</div></section>
@endif
@foreach ([['Yangi mahsulotlar',$new,['sort'=>'new']],['Ko‘p sotilganlar',$best,[]],['Chegirmalar',$sale,['sale'=>1]]] as [$title,$products,$query])
@if ($products->isNotEmpty())
<section><div class="section-head"><h2>{{ $title }}</h2><a href="{{ route('store.catalog',$query) }}">Katalog →</a></div>
<div class="product-grid">@foreach($products as $product) @include('store.card') @endforeach</div></section>
@endif
@endforeach
@if ($new->isEmpty()) <p class="empty">Hozircha katalogda mahsulot yo‘q.</p> @endif
@endsection
