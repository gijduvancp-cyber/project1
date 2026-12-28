@extends('pos.layout')
@section('content')
<div class="page-title">
<div><h1>Kassa</h1><p class="muted">{{ $actor->name }} @if($shift) · {{ $shift->cashRegister->name }} · {{ $shift->posDevice->name }} @endif</p></div>
@if($shift)<span class="badge">Smena ochiq · {{ $shift->opened_at->copy()->setTimezone('Asia/Tashkent')->format('d.m.Y H:i') }}</span>@endif
</div>
<div id="receipt-result" role="status" hidden></div>
@if($sell)
<section class="panel shift-close" id="recovery" data-actor="{{ $actor->id }}" data-sale="{{ route('pos.sale') }}" hidden>
<h2>Yozilishi tasdiqlanmagan savdo</h2>
<p>Pulni qayta olmang. Shu so‘rovni qayta yuboring yoki savdolar tarixi va terminal chekini solishtiring.</p>
<p id="recovery-status" role="status"></p>
<button type="button" id="retry-sale">Xuddi shu so‘rovni yuborish</button>
<a href="{{ route('pos.history') }}">Savdolar tarixi</a>
<button type="button" class="quiet" id="discard-sale" hidden>Tekshirildi, so‘rovni yopish</button>
</section>
@endif
@if (!$shift && $sell)
<section class="panel narrow">
<h2>Smenani ochish</h2>
@if($devices->isEmpty())
<p>Faol kassa qurilmasi yo‘q. Mas’ul xodimdan kassa yaratishni so‘rang.</p>
@else
<form method="post" action="{{ route('pos.open') }}">@csrf
<label>Kassa va qurilma<select name="device" required><option value="">Tanlang</option>
@foreach($devices as $device)<option value="{{ $device->id }}">{{ $device->cashRegister->name }} · {{ $device->name }}</option>@endforeach
</select></label>
<label>Sanab olingan boshlang‘ich naqd (UZS)<input name="cash" inputmode="decimal" value="{{ old('cash','0.00') }}" required></label>
<button type="submit">Smenani ochish</button>
</form>
@endif
</section>
@endif
@if ($shift && $sell)
<div class="workbench" data-pos data-actor="{{ $actor->id }}" data-shift="{{ $shift->id }}"
    data-lookup="{{ route('pos.lookup') }}" data-quote="{{ route('pos.quote') }}" data-sale="{{ route('pos.sale') }}">
<section class="panel">
<h2>Mahsulotlar</h2>
<form id="scan-form" class="inline">
<label>Shtrix-kod<input id="scan" type="text" maxlength="64" autocomplete="off" autofocus placeholder="Skanerlang yoki kiriting"></label>
<button type="submit">Qo‘shish</button>
</form>
<form id="search-form" class="inline">
<label>SKU, nom yoki artikul<input id="search" type="search" maxlength="100" autocomplete="off"></label>
<button class="quiet" type="submit">Qidirish</button>
</form>
<div id="search-results"></div>
<p id="scan-status" role="status" aria-live="polite"></p>
<div class="table-scroll"><table>
<thead><tr><th>Mahsulot</th><th>Miqdor</th><th>Chegirma</th><th>Jami</th><th><span class="sr-only">Amal</span></th></tr></thead>
<tbody id="cart-lines"><tr><td colspan="5">Savat bo‘sh.</td></tr></tbody>
</table></div>
</section>
<aside class="panel">
<h2>To‘lov</h2>
<p class="amount" id="total" aria-live="polite">0 UZS</p>
<form id="sale-form">
<label>To‘lov usuli<select name="method"><option value="1">Naqd</option><option value="2">Tashqi terminal</option></select></label>
<label id="tender-field">Olingan naqd (UZS)<input name="tender" inputmode="decimal" autocomplete="off"></label>
<label id="terminal-field" class="check" hidden><input type="checkbox" name="card_collected"> Ko‘rsatilgan summa tashqi terminalda amalda tasdiqlandi</label>
<p id="change" role="status"></p>
<button type="submit" id="post-sale" disabled>Savdoni yozish</button>
<button type="button" id="refresh-quote" class="quiet">Summani yangilash</button>
</form>
<p id="sale-status" role="alert"></p>
<p class="muted">Savat mahsulotni band qilmaydi. Savdo yozilganda narx va mavjudlik qayta tekshiriladi.</p>
<noscript>Savdoni yozish uchun JavaScript kerak.</noscript>
</aside>
</div>
<section class="panel shift-close">
<details><summary>Smenani yopish</summary>
<form method="post" action="{{ route('pos.close',$shift->id) }}" class="inline">@csrf
<label>Sanab olingan yakuniy naqd (UZS)<input name="cash" inputmode="decimal" required></label>
<button type="submit">Smenani yopish</button></form></details>
</section>
@endif
@if ($manage)
<section class="panel shift-close">
<h2>Kassa va qurilma yaratish</h2>
<form method="post" action="{{ route('pos.provision') }}" class="inline">@csrf
<label>Kassa nomi<input name="name" maxlength="100" value="{{ old('name') }}" required></label>
<label>Kassa kodi<input name="code" maxlength="32" value="{{ old('code') }}" required></label>
<label>Qurilma nomi<input name="device" maxlength="100" value="{{ old('device') }}" required></label>
<button type="submit">Yaratish</button></form>
</section>
@endif
@endsection
