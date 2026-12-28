@extends('pos.layout')
@section('title','Oflayn ajratmalar')
@section('content')
<h1>Oflayn ajratmalar</h1>
<section class="panel">
<h2>Variant ajratish</h2>
<p>Ajratilgan birliklar sotish uchun mavjud qoldiqdan chiqadi. Jismoniy qoldiq savdo qabul qilinguncha o‘zgarmaydi.</p>
<form method="post" action="{{ route('pos.offline.allocate') }}" class="inline">@csrf
<label>Qurilma<select name="device" required>
@foreach($devices as $device)<option value="{{ $device->id }}">{{ $device->cashRegister->name }} · {{ $device->name }}</option>@endforeach
</select></label>
<label>Aniq SKU<input name="sku" maxlength="64" required></label>
<label>Miqdor<input type="number" name="quantity" min="1" max="2147483647" required></label>
<button type="submit">Ajratish</button>
</form>
</section>
<section class="panel shift-close">
<h2>Ajratilgan qoldiq</h2>
<div class="table-scroll"><table><thead><tr><th>Qurilma</th><th>SKU</th><th>Ajratilgan</th><th>Sotilgan</th><th>Qolgan</th><th>Amal</th></tr></thead>
<tbody>
@foreach($allocations as $allocation)
<tr><td>{{ $allocation->posDevice->name }}</td><td>{{ $allocation->productVariant->sku }}</td>
<td>{{ $allocation->quantity }}</td><td>{{ $allocation->consumed_quantity }}</td><td>{{ $allocation->remaining_quantity }}</td>
<td><form method="post" action="{{ route('pos.offline.release',$allocation->id) }}">@csrf<button type="submit">Qolganini qaytarish</button></form></td></tr>
@endforeach
</tbody></table></div>
@include('pos.pager',['pages'=>$allocations])
</section>
<section class="panel shift-close">
<h2>Rad etilgan savdolar</h2>
@forelse($rejected as $operation)
<details>
<summary>{{ $operation->posDevice->name }} · {{ $operation->uuid }} · {{ $operation->error_message }}</summary>
<p>Savdo vaqti: {{ $operation->occurred_at->copy()->setTimezone('Asia/Tashkent')->format('d.m.Y H:i') }} · Summa: {{ $operation->payload[5] ?? '—' }} UZS</p>
<ul>@foreach(($operation->payload[6] ?? []) as [$allocationId,$count])<li>Ajratma {{ $allocationId }} × {{ $count }}</li>@endforeach</ul>
<form method="post" action="{{ route('pos.offline.review',$operation->id) }}" class="inline">@csrf
<label>Naqd to‘lov tekshiruvi natijasi<input name="note" maxlength="500" required></label><button type="submit">Tekshiruvni saqlash</button>
</form></details>
@empty <p>Rad etilgan savdo yo‘q.</p> @endforelse
@include('pos.pager',['pages'=>$rejected])
</section>
<section class="panel shift-close">
<h2>Yo‘qolgan qurilma</h2>
<p>Istisno holatda foydalaning. Kassa, qoldiq, saqlangan navbat va cheklar solishtirilgandan so‘ng qurilmani hisobdan chiqaring.</p>
@foreach($devices as $device)
<details><summary>{{ $device->name }} · {{ $device->cashRegister->name }}</summary>
<form method="post" action="{{ route('pos.offline.abandon',$device->id) }}">@csrf
<label>Tekshiruv natijasi va sabab<input name="note" maxlength="500" required></label>
<label class="check"><input type="checkbox" name="confirmed" value="1" required> Yo‘qolgan savdolar va sanalgan naqd bo‘yicha tekshiruv tugadi</label>
<button type="submit">Qurilmani o‘chirish</button>
</form></details>
@endforeach
</section>
@endsection
