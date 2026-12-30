@extends('store.layout')
@section('title', 'Katalog')
@section('content')
<p class="breadcrumb"><a href="{{ route('store.home') }}">Bosh sahifa</a> / Katalog</p>
<div class="page-intro"><p class="eyebrow">ADETTO KOLLEKSIYASI</p><h1>{{ filled($filters['q'] ?? null) ? 'Qidiruv natijalari' : ($facets['category'][1][$filters['category'] ?? 0] ?? (!empty($filters['sale']) ? 'Chegirmalar' : 'Katalog')) }}</h1><p>O‘zingizga mos rang va razmerni tanlang.</p></div>
<div class="catalog-layout">
<details class="filters" open><summary>Filtrlar va tartiblash</summary>
<form action="{{ route('store.catalog') }}">
<label>Qidirish<input name="q" maxlength="100" type="search" value="{{ $filters['q'] ?? '' }}"></label>
@foreach ($facets as $field=>[$label,$options])
<label>{{ $label }}<select name="{{ $field }}"><option value="">Barchasi</option>@foreach($options as $id=>$name)
<option value="{{ $id }}" @selected((int) ($filters[$field] ?? 0) === (int) $id)>{{ $name }}</option>
@endforeach</select></label>
@endforeach
<div class="fields"><label>Narxdan<input name="min" inputmode="decimal" value="{{ $filters['min'] ?? '' }}"></label><label>Narxgacha<input name="max" inputmode="decimal" value="{{ $filters['max'] ?? '' }}"></label></div>
<label class="check"><input type="checkbox" name="stock" value="1" @checked(!empty($filters['stock']))> Mavjud mahsulotlar</label>
<label class="check"><input type="checkbox" name="sale" value="1" @checked(!empty($filters['sale']))> Chegirmalar</label>
<label>Tartiblash<select name="sort"><option value="new">Eng yangi</option><option value="low" @selected(($filters['sort'] ?? '')==='low')>Arzonidan</option><option value="high" @selected(($filters['sort'] ?? '')==='high')>Qimmatidan</option></select></label>
<button>Qo‘llash</button> <a href="{{ route('store.catalog') }}">Tozalash</a>
</form></details>
<div class="catalog-results"><p class="muted result-count">{{ $products->total() }} ta mahsulot</p>
<div class="chips">@foreach($filters as $key=>$value) @if(filled($value) && $key !== 'sort') <a href="{{ route('store.catalog', \Illuminate\Support\Arr::except($filters,$key)) }}" aria-label="Filtrni olib tashlash">{{ $facets[$key][1][$value] ?? (['sale'=>'Chegirma','stock'=>'Mavjud'][$key] ?? $value) }} ×</a> @endif @endforeach</div>
<div class="product-grid">@forelse ($products as $product) @include('store.card') @empty <div class="empty catalog-empty"><span aria-hidden="true">✳</span><h2>Mahsulot topilmadi</h2><p>Filtrlarni o‘zgartiring yoki katalogdagi boshqa mahsulotlarni ko‘ring.</p><a class="button" href="{{ route('store.catalog') }}">Barcha mahsulotlar</a></div> @endforelse</div>
@include('store.pager',['pages'=>$products])
</div></div>
@endsection
