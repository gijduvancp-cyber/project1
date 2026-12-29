@extends('operations.base')
@section('title','Moliyaviy audit')
@section('content')
<section class="adet-card">
@forelse($records as $entry)
<details><summary>{{ $entry->created_at->copy()->setTimezone('Asia/Tashkent')->format('d.m.Y H:i') }} · {{ $entry->actor?->name }} · {{ $entry->action }} · #{{ $entry->subject_id }}</summary>
<dl>@foreach($entry->new_values ?? [] as $field=>$value)<dt>{{ $field }}</dt><dd>{{ is_scalar($value) ? $value : '—' }}</dd>@endforeach</dl></details>
@empty<p class="adet-empty">Audit yozuvlari yo‘q.</p>@endforelse
@include('operations.pager',['pages'=>$records])
</section>
@endsection
