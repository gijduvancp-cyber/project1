@extends('store.layout')
@section('title','Buyurtma '.$order->order_number)
@section('content')
@php
$money = \App\Domain\Storefront\PublicCatalog::money(...);
$status = fn ($value) => \App\Support\Presentation::status($value);
@endphp
<p class="breadcrumb"><a href="{{ route('customer.account') }}">Buyurtmalarim</a> / {{ $order->order_number }}</p>
<h1>Buyurtma {{ $order->order_number }}</h1>
<div class="checkout-grid">
<section class="stack"><h2>Mahsulotlar</h2>
@foreach($order->items as $item)
<article class="panel"><h3>{{ $item->product_name }}</h3>
<p>{{ $item->color_name }} · {{ $item->size_name }} × {{ $item->quantity }}</p>
@foreach ($item->reservations as $reservation)
@php
    $reservationStatus = $reservation->status === \App\Enums\StockReservationStatus::Active && $reservation->expires_at->isPast()
        ? \App\Enums\StockReservationStatus::Expired : $reservation->status;
@endphp
<p class="muted">{{ __('ui.reserved', locale:'uz') }}: {{ $status($reservationStatus) }}
@if($reservationStatus === \App\Enums\StockReservationStatus::Active)
 · {{ $reservation->expires_at->copy()->setTimezone('Asia/Tashkent')->format('d.m.Y H:i') }} gacha
@endif
</p>
@endforeach
<p>{{ $money($item->unit_price) }} / dona · Jami {{ $money($item->total) }}</p>
@if($item->discount_amount > 0)<p>Chegirma {{ $money($item->discount_amount) }}</p>@endif
</article>
@endforeach
<h2>Buyurtma tarixi</h2>
<ul>@foreach($order->statusHistories as $history)<li>{{ $status($history->new_status) }} · {{ $history->created_at->copy()->setTimezone('Asia/Tashkent')->format('d.m.Y H:i') }}</li>@endforeach</ul>
</section>
<aside class="panel stack">
<h2>{{ $money($order->total) }}</h2>
<p>Buyurtma holati: {{ $status($order->status) }}</p>
<p>To‘lov holati: {{ $status($order->payment_status) }}</p>
@if($order->payment_condition === \App\Enums\OrderPaymentCondition::Prepaid)
<p class="muted">Payme yoki Click sahifasidan qaytganingiz to‘lov tasdiqlanganini bildirmaydi. Holat provayder javobi serverda tekshirilgach yangilanadi.</p>
<a href="{{ route('customer.order', $order->order_number) }}">To‘lov holatini yangilash</a>
@endif
@if($order->delivery)
<p>Yetkazib berish: {{ $status($order->delivery->status) }}<br>{{ $order->delivery->recipient_name }} · {{ $order->delivery->phone }}<br>{{ $order->delivery->region }}, {{ $order->delivery->district }}, {{ $order->delivery->address }}</p>
@endif
@if($order->payment_condition === \App\Enums\OrderPaymentCondition::CashOnDelivery)<p>Yetkazilganda naqd to‘lov</p>@endif
@foreach($order->payments as $payment)
<p>{{ \App\Support\Presentation::status($payment->method) }} · {{ $status($payment->status) }}</p>
@php
    $provider = strtolower($payment->method->name);
@endphp
@if ($canPay && $payment->status === \App\Enums\PaymentStatus::Pending && \App\Domain\Payments\PaymentOrder::enabled($provider))
<form method="post" action="{{ route('customer.payment', [$order->order_number, $provider]) }}">@csrf<button>{{ \App\Support\Presentation::status($payment->method) }} orqali to‘lash</button></form>
@endif
@endforeach
@if($expiredPayment)<p class="errors">Mahsulotni band qilish muddati tugagan. <a href="{{ route('store.catalog') }}">Katalogga qaytish</a></p>@endif
</aside></div>
@endsection
