@extends('store.layout')
@section('title', 'Bosh sahifa')
@section('content')
@php
    $heroImage = $new->flatMap(fn ($item) => $item->productColors->flatMap->images)
        ->first(fn ($image) => Storage::disk(config('catalog.image_disk'))->exists($image->path));
@endphp
<section class="hero {{ $heroImage ? 'hero--has-image' : 'hero--no-image' }}" data-reveal>
<div class="hero-copy"><p class="eyebrow">ADETTO · KIYIMLAR KATALOGI</p>
<h1>Zamonaviy uslub, o‘zbek ruhi bilan</h1>
<p>Kundalik hayot uchun kiyimlarni kashf eting.</p>
<a class="button" href="{{ route('store.catalog') }}">Mahsulotlar <span aria-hidden="true">→</span></a></div>
<div class="hero-scene" aria-hidden="true"><div class="hero-arch"></div>
@if (! $heroImage)<span class="hero-wordmark">ADETTO</span>@endif
@if ($heroImage)<img src="{{ Storage::disk(config('catalog.image_disk'))->url($heroImage->path) }}" alt="" fetchpriority="high">@endif
<div class="hero-plinth"></div></div>
</section>
@if ($categories->isNotEmpty())
<section class="category-section" data-reveal><div class="section-head"><div><p class="eyebrow">O‘ZINGIZGA MOSINI TANLANG</p><h2>Kategoriyalar</h2></div><a href="{{ route('store.catalog') }}">Barchasi <span aria-hidden="true">→</span></a></div>
<div class="category-links">@foreach($categories->take(3) as $category)
@php
    $categoryImage = $new->where('category_id', $category->id)
        ->flatMap(fn ($item) => $item->productColors->flatMap->images)
        ->first(fn ($image) => Storage::disk(config('catalog.image_disk'))->exists($image->path));
@endphp
<a href="{{ route('store.catalog',['category'=>$category->id]) }}" data-reveal>
@if($categoryImage)<img src="{{ Storage::disk(config('catalog.image_disk'))->url($categoryImage->path) }}" alt="" loading="lazy" width="480" height="320">@endif
<span>{{ $category->name }} <span aria-hidden="true">→</span></span></a>@endforeach</div></section>
@endif
@foreach ([['Yangi mahsulotlar',$new,['sort'=>'new']],['Ko‘p sotilganlar',$best,[]],['Chegirmalar',$sale,['sale'=>1]]] as [$title,$products,$query])
@if ($products->isNotEmpty())
<section data-reveal><div class="section-head"><div><p class="eyebrow">ADETTO TANLOVI</p><h2>{{ $title }}</h2></div><a href="{{ route('store.catalog',$query) }}">Barchasini ko‘rish <span aria-hidden="true">→</span></a></div>
<div class="product-grid">@foreach($products as $product) @include('store.card') @endforeach</div></section>
@endif
@endforeach
@if ($new->isEmpty()) <div class="empty home-empty"><span aria-hidden="true">✳</span><h2>Kolleksiya tayyorlanmoqda</h2><p>Hozircha katalogda mahsulot yo‘q. Keyinroq yana tashrif buyuring.</p></div> @endif
@endsection
