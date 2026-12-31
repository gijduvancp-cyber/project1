@extends('pos.layout')
@section('title','Savdo cheki')
@section('content')
<div class="print-tools">
<a href="{{ route('pos.receipt',[$order->order_number,'width'=>58]) }}">58 mm</a>
<a href="{{ route('pos.receipt',[$order->order_number,'width'=>80]) }}">80 mm</a>
<button type="button" data-print>Chop etish</button>
</div>
<article class="slip slip-{{ $width }}">
<h1>ADETTO</h1><p>{{ __('ui.final_receipt', locale:'uz') }}</p><p>{{ $order->order_number }}</p>
@if($order->uuid)<p>So‘rov: {{ $order->uuid }}</p>@endif
<p>{{ ($order->sold_at ?? $order->created_at)->copy()->setTimezone('Asia/Tashkent')->format('d.m.Y H:i') }}<br>
@if($order->cashierSession?->cashRegister){{ $order->cashierSession->cashRegister->name }} · @endif{{ $order->creator?->name }}</p>
@foreach($order->items->sortBy('line_number') as $item)
<div class="slip-line"><strong>{{ $item->product_name }}</strong><br>{{ $item->color_name }} · {{ $item->size_name }}<br>
{{ $item->quantity }} × {{ \App\Support\Presentation::money($item->unit_price) }} · {{ \App\Support\Presentation::money($item->total) }}
@if($item->discount_amount > 0)<br>Chegirma {{ \App\Support\Presentation::money($item->discount_amount) }} @endif
</div>
@endforeach
<p><strong>Jami {{ \App\Support\Presentation::money($order->total) }}</strong></p>
@forelse($order->payments as $payment)
<p>{{ match ($payment->method) { \App\Enums\PaymentMethod::Cash => 'Naqd', \App\Enums\PaymentMethod::Card => 'Terminal', default => $payment->method->name } }} · {{ \App\Support\Presentation::money($payment->amount) }}</p>
@empty <p>To‘lov yozuvi yo‘q.</p>
@endforelse
<p>Fiskal chek emas.</p>
</article>
@endsection
