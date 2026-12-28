@extends('pos.layout')
@section('title','Shtrix-kod yorliqlari')
@section('content')
<h1>Shtrix-kod yorliqlari</h1>
<section class="panel">
<form class="inline" action="{{ route('pos.labels') }}"><label>Shtrix-kod, SKU, nom yoki artikul<input name="q" value="{{ $q }}" maxlength="100"></label><button type="submit">Qidirish</button></form>
<form method="post" action="{{ route('pos.print-labels') }}">@csrf
<div class="table-scroll"><table><thead><tr><th>Tanlash</th><th>Variant</th><th>Shtrix-kod</th><th>Nusxa</th></tr></thead>
<tbody>@forelse($variants as $variant)
<tr><td><input type="checkbox" name="selected[]" value="{{ $variant->id }}" aria-label="{{ $variant->sku }} ni tanlash"></td>
<td>{{ $variant->productColor->product->name }} · {{ $variant->productColor->color->name }} · {{ $variant->size->name }}<br>{{ $variant->sku }}</td>
<td><code>{{ $variant->barcode }}</code></td><td><input type="number" name="quantity[{{ $variant->id }}]" min="1" max="30" value="1" required aria-label="{{ $variant->sku }} nusxalari"></td></tr>
@empty<tr><td colspan="4">Variant topilmadi.</td></tr>@endforelse</tbody></table></div>
<button type="submit">Chop etish oynasi</button>
</form>
@include('pos.pager',['pages'=>$variants])
</section>
@endsection
