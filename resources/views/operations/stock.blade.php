@extends('operations.base')
@section('title','Inventarizatsiya')
@section('content')
<section class="adet-card">
<form method="get" action="{{ route('operations.index','stock') }}" class="adet-filters">
<label>Aniq SKU<input name="sku" value="{{ $sku }}" required maxlength="64"></label><button type="submit">Qoldiqni tekshirish</button>
</form>
@if($variant)
<h2>{{ $variant->productColor->product->name }} · {{ $variant->productColor->color->name }}</h2>
<p class="adet-alert adet-alert--warning">Bu rangning qoldig‘i barcha razmerlariga umumiy. Sanoq saqlansa, rangning jismoniy qoldig‘i tuzatiladi. Band qilingan va oflayn ajratilgan qoldiq o‘zgarmaydi.</p>
<p>Jismoniy qoldiq: {{ $variant->inventory?->quantity ?? 0 }} · Band qilingan qoldiq: {{ $variant->inventory?->reserved_quantity ?? 0 }} · Oflayn ajratilgan qoldiq: {{ $variant->inventory?->offline_allocated_quantity ?? 0 }}</p>
<form method="post" action="{{ route('operations.write','stock') }}" class="adet-filters">@csrf
<input type="hidden" name="sku" value="{{ $variant->sku }}"><input type="hidden" name="expected" value="{{ $variant->inventory?->quantity ?? 0 }}">
<label>Sanalgan jismoniy miqdor<input type="number" name="counted" min="0" max="4294967295" required></label>
<label>Sabab<input name="reason" maxlength="255" required></label><button type="submit">Qoldiq tuzatishini yozish</button>
</form>
@elseif($sku !== '') <p class="adet-alert adet-alert--warning">SKU topilmadi.</p> @endif
</section>
<section class="adet-card"><h2>Sanoq tarixi</h2>
@foreach($records as $entry)
<p>{{ $entry->created_at->copy()->setTimezone('Asia/Tashkent')->format('d.m.Y H:i') }} · {{ $entry->actor?->name }} · Variant {{ $entry->subject_id }} · {{ $entry->old_values['physical'] }} → {{ $entry->new_values['physical'] }} · {{ $entry->new_values['reason'] }}</p>
@endforeach
@include('operations.pager',['pages'=>$records])
</section>
@endsection
