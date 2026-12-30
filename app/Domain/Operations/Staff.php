<?php

namespace App\Domain\Operations;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

final class Staff
{
    public const ROLES = ['super_admin', 'manager', 'cashier', 'warehouse_manager', 'accountant'];

    public static function permits(User $actor): bool
    {
        return ! $actor->hasRole('cashier') && $actor->canAccessPanel(Filament::getPanel('admin')) && $actor->can('users.manage')
            && $actor->hasRole('super_admin', 'web') && ! $actor->hasRole('customer', 'web');
    }

    public function save(User $actor, array $data, ?int $targetId = null): void
    {
        DB::transaction(function () use ($actor, $targetId, $data): void {
            // All privilege-changing panel operations share this lock.
            Role::where('name', 'super_admin')->where('guard_name', 'web')->lockForUpdate()->firstOrFail();
            $fresh = User::lockForUpdate()->findOrFail($actor->id);
            abort_unless(self::permits($fresh), 403);
            if (! in_array($data['role'], self::ROLES, true)) {
                throw ValidationException::withMessages(['role' => 'Ruxsat etilmagan rol.']);
            }
            $target = $targetId === null ? new User : User::lockForUpdate()->findOrFail($targetId);
            $creating = ! $target->exists;
            if (! $creating) {
                abort_unless($target->hasAnyRole(self::ROLES) && ! $target->hasRole('customer', 'web'), 403);
            }
            $roles = $creating ? [] : $target->getRoleNames()->all();
            $before = ['roles' => $roles, 'active' => $target->is_active];
            $active = (bool) $data['active'];
            $password = $data['password'] ?? null;
            if ($creating && blank($password) || $password !== null && strlen($password) > 72) {
                throw ValidationException::withMessages(['password' => 'Parolni kiriting. Parol 72 baytdan oshmasligi kerak.']);
            }
            if ($fresh->id === $target->id && (! $active || $data['role'] !== 'super_admin')) {
                throw ValidationException::withMessages(['role' => 'O‘z boshqaruvchi rolingizni olib tashlay olmaysiz.']);
            }
            if ($target->hasRole('super_admin', 'web') && (! $active || $data['role'] !== 'super_admin')) {
                $usable = User::role('super_admin', 'web')->whereKeyNot($target->id)->where('is_active', true)
                    ->whereNotNull('password')->get()->contains(fn (User $candidate) => self::permits($candidate));
                if (! $usable) {
                    throw ValidationException::withMessages(['role' => 'Kamida bitta faol boshqaruvchi qolishi kerak.']);
                }
            }
            $openShift = ! $creating && $target->cashierSessions()->open()->exists();
            if ($openShift && (! $active || $roles !== [$data['role']])) {
                throw ValidationException::withMessages(['active' => 'Avval xodimning ochiq smenasini yoping.']);
            }
            if ($creating) {
                $target->fill(['name' => $data['name'], 'email' => $data['email']]);
            }
            $target->forceFill(['is_active' => $active]);
            if ($password !== null) {
                $target->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)]);
            }
            $target->save();
            $target->syncRoles(Role::findByName($data['role'], 'web'));
            $target->syncPermissions([]);
            if (! $creating && (! $active || $password !== null || $roles !== [$data['role']])) {
                $target->forceFill(['remember_token' => Str::random(60)])->save();
                if (config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))->where('user_id', $target->id)->delete();
                }
            }

            Audit::record($fresh, $creating ? 'staff.created' : 'staff.updated', $target, $before, [
                'roles' => [$data['role']], 'active' => $active, 'credential_rotated' => $password !== null,
            ]);
        }, 3);
    }
}
