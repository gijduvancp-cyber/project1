@extends('operations.base')
@section('title','Do‘kon sozlamalari')
@section('content')
<form method="post" class="panel" action="{{ route('operations.write','settings') }}">@csrf
<label>Do‘kon nomi<input name="name" value="{{ old('name',$values['storefront.name'] ?? config('storefront.name')) }}" maxlength="60"></label>
<label>E’lon<input name="announcement" value="{{ old('announcement',$values['storefront.announcement'] ?? config('storefront.announcement')) }}" maxlength="200"></label>
<label>Yetkazilganda to‘lanadigan buyurtma uchun band muddati (daqiqa)<input name="cod_minutes" value="{{ old('cod_minutes',$values['inventory.reservation.cod_minutes'] ?? 60) }}" type="number" min="1" max="1440" required></label>
@foreach(['about'=>'Do‘kon haqida','contact'=>'Aloqa','delivery'=>'Yetkazib berish','returns'=>'Qaytarish','privacy'=>'Maxfiylik','terms'=>'Shartlar'] as $page=>$label)
@php
    $entry = isset($values['storefront.info.'.$page]) ? json_decode($values['storefront.info.'.$page], true) : config('storefront.information.'.$page, []);
@endphp
<details><summary>{{ $label }}</summary>
<label>Sarlavha<input name="{{ $page }}_title" maxlength="100" value="{{ old($page.'_title',$entry['title'] ?? '') }}"></label>
<label>Tasdiqlangan matn<textarea name="{{ $page }}_body" maxlength="2000" rows="4">{{ old($page.'_body',$entry['body'] ?? '') }}</textarea></label>
</details>
@endforeach
<button type="submit">Sozlamalarni saqlash</button>
</form>
<section class="panel shift-close"><h2>So‘nggi o‘zgarishlar</h2>
@foreach($history as $entry)
<details><summary>{{ $entry->created_at->copy()->setTimezone('Asia/Tashkent')->format('d.m.Y H:i') }} · {{ $entry->actor?->name }} · {{ $entry->action }} · #{{ $entry->subject_id }}</summary>
<pre>{{ json_encode($entry->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details>
@endforeach
</section>
@endsection
