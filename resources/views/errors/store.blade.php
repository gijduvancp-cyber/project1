<!doctype html>
<html lang="uz"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex"><title>{{ $title }} · {{ config('storefront.name') }}</title>
<link rel="stylesheet" href="{{ asset('store/site.css') }}">
<main class="wrap main"><a class="brand" href="{{ url('/') }}">@include('store.brand')</a><section class="narrow">
<h1>{{ $title }}</h1><a class="button" href="{{ url('/') }}">Bosh sahifaga qaytish</a>
</section></main></html>
