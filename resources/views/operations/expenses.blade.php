@extends('operations.base')
@section('title','Xarajatlar')
@section('content')
<section class="adet-card"><h2>Turkum yaratish</h2>
<form method="post" action="{{ route('operations.write','expenses') }}" class="adet-filters">@csrf
<input type="hidden" name="action" value="category">
<label>Nomi<input name="name" maxlength="150" required></label><label>Tavsif<input name="description" maxlength="500"></label>
<button type="submit">Turkum qo‘shish</button></form>
<h2>Xarajat yozish</h2>
<form method="post" action="{{ route('operations.write','expenses') }}" class="adet-filters">@csrf
<input type="hidden" name="action" value="expense">
<label>Turkum<select name="expense_category_id" required>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></label>
<label>Summa (UZS)<input name="amount" inputmode="decimal" required></label>
<label>Sana<input type="date" name="expense_date" value="{{ now('Asia/Tashkent')->toDateString() }}" required></label>
<label>Tavsif<input name="description" maxlength="500" required></label>
@include('operations.shift-options')
<label class="adet-check"><input type="checkbox" name="confirmed" value="1" required> Xarajat amalga oshirilgan va boshqa kassa harakati sifatida yozilmagan</label>
<button type="submit">Xarajatni yozish</button></form></section>
<section class="adet-card"><h2>Tarix</h2>
@foreach($records as $entry)
<p>{{ $entry->expense_date->format('d.m.Y') }} · {{ $entry->expenseCategory->name }} · {{ $entry->description }} · {{ \App\Support\Presentation::money($entry->amount) }} · {{ $entry->user->name }} · Smena {{ $entry->cashier_session_id ?? '—' }}</p>
@endforeach
@include('operations.pager',['pages'=>$records])
</section>
@endsection
