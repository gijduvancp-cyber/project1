@extends('pos.layout')
@section('title','Savdolar va smenalar')
@section('content')
<h1>Savdolar va smenalar</h1>
<section class="panel">
<h2>Savdolar</h2>
<div class="table-scroll"><table><thead><tr><th>Raqam</th><th>Vaqt (Toshkent)</th><th>Jami</th><th>Chek</th></tr></thead>
<tbody>@forelse($sales as $order)
<tr><td>{{ $order->order_number }}</td><td>{{ ($order->sold_at ?? $order->created_at)->copy()->setTimezone('Asia/Tashkent')->format('d.m.Y H:i') }}</td>
<td>{{ \App\Domain\Storefront\PublicCatalog::money($order->total) }}</td><td><a href="{{ route('pos.receipt',$order->order_number) }}">Ko‘rish</a></td></tr>
@empty<tr><td colspan="4">Savdo yo‘q.</td></tr>@endforelse</tbody></table></div>
@include('pos.pager',['pages'=>$sales])
</section>
<section class="panel shift-close">
<h2>Smenalar</h2>
<div class="table-scroll"><table><thead><tr><th>Kassa</th><th>Kassir</th><th>Ochilgan</th><th>Yopilgan</th><th>Boshlang‘ich</th><th>Hisoblangan kassa naqd puli</th><th>Sanalgan kassa naqd puli</th><th>Farq</th></tr></thead>
<tbody>@forelse($shifts as $shift)
<tr><td>{{ $shift->cashRegister->name }}</td><td>{{ $shift->cashier->name }}</td>
<td>{{ $shift->opened_at->copy()->setTimezone('Asia/Tashkent')->format('d.m.Y H:i') }}</td>
<td>{{ $shift->closed_at?->copy()->setTimezone('Asia/Tashkent')->format('d.m.Y H:i') ?? 'Ochiq' }}</td>
@foreach([$shift->opening_cash,$shift->expected_cash,$shift->closing_cash,$shift->cash_difference] as $cash)
<td>{{ $cash === null ? '—' : \App\Domain\Storefront\PublicCatalog::money($cash) }}</td>
@endforeach</tr>
@if($manage && $shift->status === \App\Enums\CashierSessionStatus::Open)
<tr><td colspan="8"><details><summary>Smena amallari</summary>
<form method="post" action="{{ route('pos.movement',$shift->id) }}" class="inline">@csrf
<label>Harakat<select name="type"><option value="1">Kassaga kirim</option><option value="2">Kassadan chiqim</option></select></label>
<label>Summa (UZS)<input name="amount" inputmode="decimal" required></label>
<label>Sabab<input name="reason" maxlength="255" required></label>
<button type="submit">Harakatni yozish</button></form>
<form method="post" action="{{ route('pos.close',$shift->id) }}" class="inline">@csrf
<label>Sanab olingan yakuniy naqd (UZS)<input name="cash" inputmode="decimal" required></label>
<button type="submit">Smenani yopish</button></form>
</details></td></tr>
@endif
@empty<tr><td colspan="8">Smena yo‘q.</td></tr>@endforelse</tbody></table></div>
@include('pos.pager',['pages'=>$shifts])
</section>
@endsection
