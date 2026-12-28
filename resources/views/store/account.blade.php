@extends('store.layout')
@section('title','Shaxsiy kabinet')
@section('content')
@php
    $money = \App\Domain\Storefront\PublicCatalog::money(...);
@endphp
<h1>Shaxsiy kabinet</h1>
<div class="account-grid">
<section class="stack"><h2>Buyurtmalarim</h2>
@forelse($orders as $order)
<article class="panel"><a href="{{ route('customer.order',$order->order_number) }}">{{ $order->order_number }}</a>
<p>{{ $order->created_at->copy()->setTimezone('Asia/Tashkent')->format('d.m.Y H:i') }}</p>
<p>{{ __('store.status.'.$order->status->name, locale:'uz') }} · {{ __('store.status.'.$order->payment_status->name, locale:'uz') }} · {{ $money($order->total) }}</p></article>
@empty <p class="empty">Hozircha buyurtmalaringiz yo‘q. <a href="{{ route('store.catalog') }}">Katalog</a></p> @endforelse
@include('store.pager',['pages'=>$orders])
</section>
<aside class="panel"><h2>Profil</h2><p>{{ $customer->name }}</p><p>{{ $customer->phone }}</p>
<form method="post" action="{{ route('customer.logout') }}">@csrf<button class="secondary">Chiqish</button></form></aside></div>
@endsection
