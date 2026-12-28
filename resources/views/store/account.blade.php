@extends('store.layout')
@section('title', 'Account')
@section('content')
<h1>Your account</h1>
<section>
    <p>{{ $customer->name }} · {{ $customer->phone }}</p>
    <form method="post" action="{{ route('customer.logout') }}">@csrf<button>Sign out</button></form>
</section>
<h2>Your orders</h2>
<ul>
    @forelse ($orders as $order)
        <li><a href="{{ route('customer.order', $order->order_number) }}">{{ $order->order_number }}</a> · {{ $order->status->name }} · {{ $order->total }} UZS</li>
    @empty
        <li>You have no orders yet.</li>
    @endforelse
</ul>
{{ $orders->links() }}
@endsection
