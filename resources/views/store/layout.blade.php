<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Project1</title>
    <style>
        body { font: 1rem system-ui, sans-serif; color: #193029; background: #f7f6f0; margin: 0 auto; max-width: 66rem; padding: 1.25rem; }
        nav, .row { display: flex; gap: 1rem; align-items: center; flex-wrap: wrap; }
        nav { justify-content: space-between; border-bottom: 1px solid #bdc9bc; padding-bottom: 1rem; }
        a { color: #175a40; } h1 { font: 2.5rem Georgia, serif; }
        .grid { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 17rem), 1fr)); }
        article, section { background: white; border: 1px solid #d5dfd1; padding: 1.25rem; border-radius: .5rem; }
        label { display: block; margin: .5rem 0; } input, button { font: inherit; padding: .5rem; }
        input[type=number] { width: 5rem; } button { background: #175a40; color: white; border: 0; border-radius: .25rem; cursor: pointer; }
        .errors { color: #8a231d; } .stack > * + * { margin-top: 1rem; }
        img { width: 100%; aspect-ratio: 4/3; object-fit: cover; }
    </style>
</head>
<body>
<nav><a href="{{ route('store.home') }}">Project1 catalog</a><a href="{{ route('store.cart') }}">Cart</a><a href="{{ route(auth('customer')->check() ? 'customer.account' : 'customer.login') }}">Account</a></nav>
<main>
    @if ($errors->any())
        <ul class="errors" role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif
    @yield('content')
</main>
</body>
</html>
