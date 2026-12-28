<?php

use App\Domain\Orders\ReservationExpiry;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

// No default administrator credentials are shipped with the project.
Artisan::command('project1:create-admin', function () {
    $name = $this->ask('Administrator name');
    $email = strtolower(trim((string) $this->ask('Administrator email')));
    $password = $this->secret('Password (at least 12 characters)');
    $confirmation = $this->secret('Confirm password');

    $validator = Validator::make(
        ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
        [
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email',
            'password' => ['required', 'string', Password::min(12)->mixedCase()->numbers()->symbols(), 'confirmed'],
        ]
    );

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $message) {
            $this->error($message);
        }

        return 1;
    }

    try {
        DB::transaction(function () use ($name, $email, $password): void {
            $role = Role::query()->where('name', 'super_admin')->where('guard_name', 'web')->lockForUpdate()->first();
            $permission = Permission::query()->where('name', 'admin.access')->where('guard_name', 'web')->first();

            if (! $role || ! $permission || ! $role->hasPermissionTo($permission)) {
                throw new DomainException('Required administrator role or permission seed data is missing.');
            }

            $user = User::create(['name' => $name, 'email' => $email, 'password' => Hash::make($password)]);
            $user->assignRole($role);
        });
    } catch (DomainException $exception) {
        $this->error($exception->getMessage());

        return 1;
    } catch (QueryException $exception) {
        $this->error('Administrator could not be created. Check email uniqueness and database setup.');

        return 1;
    }

    $this->info('Administrator created. Sign in at /admin.');

    return 0;
})->purpose('Create the first real administrator interactively after database setup');

Artisan::command('project1:expire-reservations', function (): void {
    app(ReservationExpiry::class)->run();
})->purpose('Release expired stock reservations');

Schedule::command('project1:expire-reservations')->everyMinute()->withoutOverlapping();
