@extends('store.layout')
@section('title', 'Order '.$order->order_number)
@section('content')
<h1>Order {{ $order->order_number }}</h1>
<section>
    <p>Order status: {{ $order->status->name }}</p>
    <p>Delivery: {{ $order->delivery?->status->name ?? 'Unavailable' }}</p>
    <p>Payment: {{ $order->payment_status->name }} · {{ $order->total }} UZS</p>
    <ul>@foreach ($order->items as $item)<li>{{ $item->product_name }} · {{ $item->color_name }} · {{ $item->size_name }} × {{ $item->quantity }}</li>@endforeach</ul>
    <a href="{{ route('customer.account') }}">Back to your orders</a>
</section>
@endsection
