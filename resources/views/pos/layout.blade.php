<!doctype html>
<html lang="uz">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Kassa') · ADETTO</title>
<link rel="stylesheet" href="{{ asset('pos/site.css') }}">
<script defer src="{{ asset('pos/site.js') }}"></script>
</head>
<body>
<header class="top"><div class="wrap top-inner">
<a class="brand" href="{{ route('pos.home') }}">@include('store.brand') <span>Kassa</span></a>
@auth('web')
<nav aria-label="Kassa navigatsiyasi">
@if(\App\Domain\Pos\PosAccess::sell(auth('web')->user()))
<a href="{{ asset('pos/offline.html') }}">Oflayn kassa</a>
@endif
@if(\App\Domain\Pos\PosAccess::manage(auth('web')->user()))
<a href="{{ route('pos.offline.manage') }}">Oflayn ajratmalar</a>
@endif
@if(\App\Domain\Pos\PosAccess::sell(auth('web')->user()) || \App\Domain\Pos\PosAccess::manage(auth('web')->user()))
<a href="{{ route('pos.history') }}">Savdolar va smenalar</a>
@endif
@if(\App\Domain\Pos\PosAccess::labels(auth('web')->user()))
<a href="{{ route('pos.labels') }}">Shtrix-kod yorliqlari</a>
@endif
<form action="{{ route('pos.logout') }}" method="post">@csrf<button type="submit" class="quiet">Chiqish</button></form>
</nav>
@endauth
</div></header>
<main class="wrap">
@if(session('pos_status'))<p class="notice" role="status">{{ session('pos_status') }}</p>@endif
@if($errors->any())<ul class="error" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
@yield('content')
</main>
</body></html>
