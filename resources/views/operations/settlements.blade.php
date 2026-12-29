@extends('operations.base')
@section('title','Qaytarim va almashtiruv hisob-kitobi')
@section('content')
<section class="adet-card">
<form action="{{ route('operations.index','settlements') }}" class="adet-filters">
<label>Qaytarim UUID<input name="reference" value="{{ $reference }}" required maxlength="36"></label><button type="submit">Qidirish</button>
</form>
<p>So‘nggi qaytarimlar</p>
<ul>@foreach($recent as $return)
<li><a href="{{ route('operations.index',['section'=>'settlements','reference'=>$return->uuid]) }}">{{ $return->order->order_number }} · {{ $return->uuid }}</a></li>
@endforeach</ul>
</section>
@if($record)
<section class="adet-card">
<h2>{{ $record->order->order_number }}</h2>
<p>{{ $record->uuid }} · Qaytarilgan mahsulot qiymati: {{ \App\Support\Presentation::money((string) $credit) }}</p>
@if($record->replacement_order_id)
<p>Almashtiruv: {{ $record->replacementOrder->order_number }} · Saqlangan yangi narx: {{ $quoted ?? 'mavjud emas' }} UZS</p>
@endif
@php
    $difference = $quoted?->minus($credit);
    $payments = $record->order->payments->where('status', \App\Enums\PaymentStatus::Succeeded);
@endphp
@if(!$record->replacement_order_id || $difference?->isNegative())
<h3>Amalda qaytarilgan to‘lov yoki provayder uchun qo‘lda so‘rov</h3>
<p class="adet-alert adet-alert--warning">Naqd pul amalda berilgach yozing. Terminal qaytarimini mas’ul xodim chek bo‘yicha tasdiqlaydi. Payme va Click yozuvi pul qaytarilganini anglatmaydi.</p>
<form method="post" action="{{ route('operations.write','settlements') }}" class="adet-filters">@csrf
<input type="hidden" name="action" value="refund"><input type="hidden" name="return_id" value="{{ $record->id }}">
<input type="hidden" name="request_id" value="{{ old('request_id',(string) \Illuminate\Support\Str::uuid()) }}">
<label>Asl to‘lov<select name="payment" required>
@foreach($payments as $payment)<option value="{{ $payment->id }}">#{{ $payment->id }} · {{ \App\Support\Presentation::status($payment->method) }} · {{ \App\Support\Presentation::money($payment->amount) }}</option>@endforeach
</select></label>
<label>Qaytarim summasi (UZS)<input name="amount" inputmode="decimal" required></label>
<label>Tashqi terminal yoki provayder raqami<input name="reference" maxlength="191"></label>
@include('operations.shift-options')
<label class="adet-check"><input type="checkbox" name="confirmed" value="1"> Naqd yoki terminal qaytarimi yakunlandi</label>
<button type="submit" @disabled($payments->isEmpty())>Qaytarimni yozish</button></form>
@elseif($difference?->isPositive())
<p class="adet-alert">Narx farqi almashtiruvga alohida yoziladi. Asl savdo summasi o‘zgarmaydi.</p>
<h3>Qo‘shimcha to‘lov: {{ \App\Support\Presentation::money((string) $difference) }}</h3>
<form method="post" action="{{ route('operations.write','settlements') }}" class="adet-filters">@csrf
<input type="hidden" name="action" value="collect"><input type="hidden" name="return_id" value="{{ $record->id }}">
<input type="hidden" name="request_id" value="{{ old('request_id',(string) \Illuminate\Support\Str::uuid()) }}">
<label>Usul<select name="method"><option value="1">Naqd</option><option value="2">Terminal</option></select></label>
<label>Amalda olingan summa (UZS)<input name="amount" inputmode="decimal" value="{{ $difference }}" required></label>
<label>Terminal raqami<input name="reference" maxlength="191"></label>
@include('operations.shift-options')
<label class="adet-check"><input type="checkbox" name="confirmed" value="1" required> To‘lov olindi</label>
<button type="submit">Qo‘shimcha to‘lovni yozish</button></form>
@else
<p>{{ $quoted ? 'Narx farqi yo‘q.' : 'Tarixiy almashtiruv narxi saqlanmagan. Bu yozuv uchun pul hisob-kitobi mavjud emas.' }}</p>
@endif
<h3>Qaytarimlar tarixi</h3>
@forelse($record->refunds as $refund)
<p>{{ \App\Support\Presentation::money($refund->amount) }} · {{ \App\Support\Presentation::status($refund->payment->method) }} · {{ \App\Support\Presentation::status($refund->status) }} · {{ $refund->refunded_at?->copy()->setTimezone('Asia/Tashkent')->format('d.m.Y H:i') ?? '—' }}</p>
@empty<p class="adet-empty">Qaytarim yo‘q.</p>@endforelse
</section>
@elseif($reference)
<p class="adet-alert adet-alert--warning">Yakunlangan qaytarim topilmadi.</p>
@endif
@endsection
