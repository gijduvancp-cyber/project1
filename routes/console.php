<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

// No default administrator credentials are shipped with the project.
Artisan::command('project1:create-admin', function () {
    $name = $this->ask('Administrator name');
    $email = strtolower(trim((string) $this->ask('Administrator email')));
    $password = $this->secret('Password (at least 12 characters)');
    $confirmation = $this->secret('Confirm password');

    $validator = Validator::make(
        ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
        ['name' => 'required|string|max:150', 'email' => 'required|email|unique:users,email', 'password' => 'required|string|min:12|confirmed']
    );

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $message) {
            $this->error($message);
        }
        return 1;
    }

    DB::transaction(function () use ($name, $email, $password): void {
        $role = Role::findByName('super_admin', 'web');
        $user = User::create(['name' => $name, 'email' => $email, 'password' => Hash::make($password)]);
        $user->assignRole($role);
    });

    $this->info('Administrator created. Sign in at /admin.');
    return 0;
})->purpose('Create the first real administrator interactively after database setup');
