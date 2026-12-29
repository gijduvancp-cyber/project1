@extends('store.layout')
@section('title', 'Bosh sahifa')
@section('content')
@php
    $heroProduct = $new->first(fn ($item) => $item->productColors->flatMap->images->isNotEmpty());
    $heroImage = $heroProduct?->productColors->flatMap->images->first(fn ($image) => Storage::disk(config('catalog.image_disk'))->exists($image->path));
@endphp
<section class="hero {{ $heroImage ? 'hero--has-image' : 'hero--no-image' }}">
<div class="hero-copy"><p class="eyebrow">ADETTO · KIYIMLAR KATALOGI</p>
<h1>Zamonaviy uslub, o‘zbek ruhi bilan</h1>
<p>Kundalik hayot uchun kiyimlarni kashf eting.</p>
<a class="button" href="{{ route('store.catalog') }}">Mahsulotlar <span aria-hidden="true">→</span></a></div>
<div class="hero-scene" aria-hidden="true"><div class="hero-arch"></div>
@if ($heroImage)<img src="{{ Storage::disk(config('catalog.image_disk'))->url($heroImage->path) }}" alt="" fetchpriority="high">@endif
<div class="hero-plinth"></div></div>
</section>
@if ($categories->isNotEmpty())
<section class="category-section"><div class="section-head"><h2>Kategoriyalar</h2><a href="{{ route('store.catalog') }}">Barchasi <span aria-hidden="true">→</span></a></div>
<div class="category-links">@foreach($categories->take(3) as $category)
@php
    $categoryProduct = $new->first(fn ($item) => $item->category_id === $category->id && $item->productColors->flatMap->images->isNotEmpty());
    $categoryImage = $categoryProduct?->productColors->flatMap->images->first(fn ($image) => Storage::disk(config('catalog.image_disk'))->exists($image->path));
@endphp
<a href="{{ route('store.catalog',['category'=>$category->id]) }}">
@if($categoryImage)<img src="{{ Storage::disk(config('catalog.image_disk'))->url($categoryImage->path) }}" alt="" loading="lazy">@endif
<span>{{ $category->name }} <span aria-hidden="true">→</span></span></a>@endforeach</div></section>
@endif
@foreach ([['Yangi mahsulotlar',$new,['sort'=>'new']],['Ko‘p sotilganlar',$best,[]],['Chegirmalar',$sale,['sale'=>1]]] as [$title,$products,$query])
@if ($products->isNotEmpty())
<section><div class="section-head"><h2>{{ $title }}</h2><a href="{{ route('store.catalog',$query) }}">Katalog →</a></div>
<div class="product-grid">@foreach($products as $product) @include('store.card') @endforeach</div></section>
@endif
@endforeach
@if ($new->isEmpty()) <p class="empty">Hozircha katalogda mahsulot yo‘q.</p> @endif
@endsection
