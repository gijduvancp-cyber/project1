<label>Naqd smena<select name="shift"><option value="">Kassa ishlatilmagan</option>
@foreach($shifts as $shift)<option value="{{ $shift->id }}">{{ $shift->cashRegister->name }} · {{ $shift->cashier->name }} · #{{ $shift->id }}</option>@endforeach
</select></label>
