<!doctype html>
<html lang="uz">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Bosh sahifa') · {{ config('storefront.name') }}</title>
<meta name="description" content="@yield('description', 'ADETTO kiyimlar katalogi')">
@if (request()->routeIs('store.home', 'store.catalog', 'store.product', 'store.info'))
<link rel="canonical" href="{{ request()->url() }}">
<meta property="og:title" content="@yield('title', 'ADETTO')">
@hasSection('og_image')<meta property="og:image" content="@yield('og_image')">@endif
@else
<meta name="robots" content="noindex, nofollow">
@endif
@if ($favicon = config('storefront.favicon')) <link rel="icon" href="{{ asset($favicon) }}"> @endif
<link rel="stylesheet" href="{{ asset('store/site.css') }}">
<link rel="stylesheet" href="{{ asset('store/editorial.css') }}">
<script defer src="{{ asset('store/site.js') }}"></script>
</head>
<body>
<a class="skip" href="#main">Asosiy mazmunga o‘tish</a>
@if ($announcement = config('storefront.announcement')) <div class="announcement">{{ $announcement }}</div> @endif
@php
    $cartToken = session('store.cart_token');
    $cartCount = $cartToken ? \Illuminate\Support\Facades\DB::table('cart_items')->join('carts', 'carts.id', '=', 'cart_items.cart_id')->where('carts.session_token', $cartToken)->sum('cart_items.quantity') : 0;
@endphp
<header class="store-header">
<div class="top wrap">
<details class="mobile-menu"><summary>Menyu</summary><nav>
<a href="{{ route('store.catalog') }}">Katalog</a>
@foreach (\App\Domain\Storefront\PublicCatalog::categories()->orderBy('name')->limit(12)->get() as $category)
<a href="{{ route('store.catalog', ['category'=>$category->id]) }}">{{ $category->name }}</a>
@endforeach
</nav></details>
<a class="brand" href="{{ route('store.home') }}">@include('store.brand')</a>
<nav class="desktop"><a href="{{ route('store.home') }}">Bosh sahifa</a><a href="{{ route('store.catalog') }}">Mahsulotlar</a><a href="{{ route('store.catalog', ['sort'=>'new']) }}">Yangi mahsulotlar</a><a href="{{ route('store.catalog', ['sale'=>1]) }}">Chegirmalar</a></nav>
<form class="search" data-search="{{ route('store.suggestions') }}" action="{{ route('store.catalog') }}"><input aria-label="Mahsulot qidirish" type="search" name="q" maxlength="100" placeholder="Qidirish" value="{{ is_string(request('q')) ? request('q') : '' }}"><button aria-label="Qidirish">Qidirish</button><div class="suggestions" data-suggestions hidden></div></form>
<nav class="desktop"><a href="{{ route('store.wishlist') }}">Sevimlilar</a><a href="{{ route(auth('customer')->check() ? 'customer.account' : 'customer.login') }}">Profil</a><a href="{{ route('store.cart') }}">Savat ({{ $cartCount }})</a></nav>
</div>
</header>
<main class="wrap main" id="main">
@if (session('store_status')) <p class="notice" role="status">{{ session('store_status') }}</p> @endif
@if (isset($errors) && $errors->any())
<ul class="errors" role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
@endif
@yield('content')
</main>
<footer><div class="wrap footer-grid"><div class="footer-brand"><a class="brand" href="{{ route('store.home') }}">@include('store.brand')</a><p>Kiyimlar katalogi</p></div><nav><a href="{{ route('store.catalog') }}">Katalog</a><a href="{{ route('customer.account') }}">Shaxsiy kabinet</a></nav>
<nav>@foreach (config('storefront.information', []) as $page => $info) @if (filled($info['body'] ?? null) && filled($info['title'] ?? null)) <a href="{{ route('store.info', $page) }}">{{ $info['title'] }}</a> @endif @endforeach</nav></div></footer>
<nav class="bottom" aria-label="Asosiy navigatsiya">
@foreach (['store.home'=>'Bosh sahifa','store.catalog'=>'Katalog','store.wishlist'=>'Sevimlilar','store.cart'=>'Savat','customer.account'=>'Profil'] as $route=>$label)
<a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif>{{ $label }}@if ($route === 'store.cart' && $cartCount) ({{ $cartCount }})@endif</a>
@endforeach
</nav>
</body>
</html>
