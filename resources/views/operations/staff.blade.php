@extends('operations.base')
@section('title','Xodimlarni boshqarish')
@section('content')
<section class="adet-card">
<h2>Yangi xodim</h2>
<form method="post" action="{{ route('operations.write','staff') }}" class="adet-filters">@csrf
<label>Ism<input name="name" value="{{ old('name') }}" required maxlength="150"></label>
<label>Ish elektron pochtasi<input type="email" name="email" value="{{ old('email') }}" required maxlength="255"></label>
@include('operations.staff-fields',['person'=>null])
<button type="submit">Xodim yaratish</button>
</form></section>
<section class="adet-card"><h2>Xodimlar</h2>
@foreach($records as $person)
<details><summary>{{ $person->name }} · {{ $person->email }} · {{ $person->getRoleNames()->join(', ') }} · {{ $person->is_active ? 'Faol' : 'Faol emas' }}</summary>
<form method="post" action="{{ route('operations.write','staff') }}" class="adet-filters">@csrf
<input type="hidden" name="staff_id" value="{{ $person->id }}">
@include('operations.staff-fields',['person'=>$person])
<button type="submit">Saqlash</button>
</form></details>
@endforeach
@include('operations.pager',['pages'=>$records])
</section>
<section class="adet-card"><h2>So‘nggi o‘zgarishlar</h2>
@foreach($history as $entry)
<details><summary>{{ $entry->created_at->copy()->setTimezone('Asia/Tashkent')->format('d.m.Y H:i') }} · {{ $entry->actor?->name }} · {{ $entry->action }} · #{{ $entry->subject_id }}</summary>
<pre>{{ json_encode($entry->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details>
@endforeach
</section>
@endsection
