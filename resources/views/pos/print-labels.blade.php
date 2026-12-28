@extends('pos.layout')
@section('title','Yorliqlarni chop etish')
@section('content')
<div class="print-tools"><a href="{{ route('pos.labels') }}">Orqaga</a><button type="button" data-print>Chop etish</button></div>
<div class="label-sheet">
@foreach($labels as $label)
@for($copy = 0; $copy < $label['quantity']; $copy++)
<div class="barcode-label">
<strong>{{ $label['name'] }}</strong>
<svg xmlns="http://www.w3.org/2000/svg" width="{{ $label['pattern']['modules'] * .25 }}mm" height="14mm" viewBox="0 0 {{ $label['pattern']['modules'] }} 56" role="img" aria-label="Code 128: {{ $label['barcode'] }}" shape-rendering="crispEdges">
<rect width="100%" height="100%" fill="white"/>
@foreach($label['pattern']['bars'] as [$x,$w])<rect x="{{ $x }}" y="0" width="{{ $w }}" height="56" fill="black"/>@endforeach
</svg>
<code>{{ $label['barcode'] }}</code>
</div>
@endfor
@endforeach
</div>
@endsection
