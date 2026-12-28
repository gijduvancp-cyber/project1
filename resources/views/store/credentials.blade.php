@extends('store.layout')
@section('title', $register ? 'Ro‘yxatdan o‘tish' : 'Kirish')
@section('content')
<div class="narrow">
<a class="brand" href="{{ route('store.home') }}">@include('store.brand')</a>
<h1>{{ $register ? 'Ro‘yxatdan o‘tish' : 'Kirish' }}</h1>
<section class="panel">
<form method="post" action="{{ route($register ? 'customer.register' : 'customer.login') }}">@csrf
<input type="hidden" name="next" value="{{ request('next') === 'cart' ? 'cart' : '' }}">
@if ($register)<label>Ism<input name="name" autocomplete="name" maxlength="150" value="{{ old('name') }}" required></label>@endif
<label>Telefon, davlat kodi bilan<input type="tel" name="phone" autocomplete="tel" value="{{ old('phone') }}" placeholder="+998…" required></label>
<label>Parol<input id="customer-password" type="password" name="password" autocomplete="{{ $register ? 'new-password' : 'current-password' }}" required></label>
<button class="secondary" type="button" data-password="customer-password" aria-pressed="false">Parolni ko‘rsatish</button>
@if($register)<p>Telefon egaligi SMS orqali tasdiqlanmaydi.</p><p>Kamida 12 ta belgidan foydalaning.</p><label>Parolni tasdiqlash<input type="password" name="password_confirmation" autocomplete="new-password" required></label>@endif
<button type="submit">{{ $register ? 'Hisob yaratish' : 'Kirish' }}</button>
</form>
<p><a href="{{ route($register ? 'customer.login' : 'customer.register', request('next') === 'cart' ? ['next'=>'cart'] : []) }}">{{ $register ? 'Hisobingiz bormi? Kiring' : 'Hisob yaratish' }}</a></p>
</section></div>
@endsection
