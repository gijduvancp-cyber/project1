<!doctype html>
<html lang="uz">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>@yield('title') · ADETTO</title>
<link rel="stylesheet" href="{{ asset('pos/site.css') }}"><style>pre{white-space:pre-wrap;overflow-wrap:anywhere}textarea{font:inherit;max-width:100%;padding:.5rem}</style></head>
<body><header class="top"><div class="wrap top-inner"><a href="{{ url('/admin') }}">← Boshqaruv paneli</a><strong>ADETTO · Amaliyotlar</strong></div></header>
<main class="wrap"><h1>@yield('title')</h1>
@if(session('operation_status'))<p class="notice" role="status">{{ session('operation_status') }}</p>@endif
@if($errors->any())<ul class="error" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
@yield('content')
</main></body></html>
