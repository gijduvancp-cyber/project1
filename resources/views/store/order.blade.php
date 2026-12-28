@extends('store.layout')
@section('title', 'Order '.$order->order_number)
@section('content')
<h1>Order {{ $order->order_number }}</h1>
<section>
    <p>Order status: {{ $order->status->name }}</p>
    <p>Delivery: {{ $order->delivery?->status->name ?? 'Unavailable' }}</p>
    <p>Payment: {{ $order->payment_status->name }} · {{ $order->total }} UZS</p>
    @if ($order->payment_condition === \App\Enums\OrderPaymentCondition::Prepaid && $order->payment_status === \App\Enums\OrderPaymentStatus::Pending && $order->status !== \App\Enums\OrderStatus::Cancelled)
        @foreach ($order->payments as $payment)
            @php($provider = strtolower($payment->method->name))
            @if ($payment->status === \App\Enums\PaymentStatus::Pending && \App\Domain\Payments\PaymentOrder::enabled($provider))
                <form method="post" action="{{ route('customer.payment', [$order->order_number, $provider]) }}">@csrf<button>Pay with {{ $payment->method->name }}</button></form>
            @endif
        @endforeach
    @endif
    <ul>@foreach ($order->items as $item)<li>{{ $item->product_name }} · {{ $item->color_name }} · {{ $item->size_name }} × {{ $item->quantity }}</li>@endforeach</ul>
    <a href="{{ route('customer.account') }}">Back to your orders</a>
</section>
@endsection
