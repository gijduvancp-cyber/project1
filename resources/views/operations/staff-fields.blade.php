<label>Rol<select name="role" required>
@foreach(\App\Domain\Operations\Staff::ROLES as $role)
<option value="{{ $role }}" @selected($person?->roles->first()?->name === $role)>{{ $role }}</option>
@endforeach
</select></label>
<label>Holat<select name="active"><option value="1" @selected($person?->is_active ?? true)>Faol</option>
<option value="0" @selected($person && !$person->is_active)>Faol emas</option></select></label>
<label>{{ $person ? 'Yangi parol (ixtiyoriy)' : 'Parol' }}<input type="password" name="password" autocomplete="new-password" @required(!$person) minlength="12" maxlength="72"></label>
<label>Parolni takrorlash<input type="password" name="password_confirmation" autocomplete="new-password" @required(!$person)></label>
<label>O‘z parolingiz<input type="password" name="current_password" autocomplete="current-password" required></label>
