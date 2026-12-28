<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\PendingCommand;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    private function commandWith(string $email, string $password, string $confirmation): PendingCommand
    {
        return $this->artisan('project1:create-admin')
            ->expectsQuestion('Administrator name', 'Test Administrator')
            ->expectsQuestion('Administrator email', $email)
            ->expectsQuestion('Password (at least 12 characters)', $password)
            ->expectsQuestion('Confirm password', $confirmation);
    }

    public function test_command_creates_hashed_privileged_admin_atomically(): void
    {
        $this->commandWith('new-admin@example.invalid', 'Strong-Password-123!', 'Strong-Password-123!')
            ->expectsOutput('Administrator created. Sign in at /admin.')
            ->assertExitCode(0);

        $user = User::where('email', 'new-admin@example.invalid')->firstOrFail();
        self::assertTrue(Hash::check('Strong-Password-123!', $user->password));
        self::assertTrue($user->hasRole('super_admin'));
        self::assertTrue($user->can('admin.access'));
        self::assertTrue($user->is_active);
    }

    public function test_command_rejects_invalid_email_mismatched_and_weak_passwords(): void
    {
        $this->commandWith('bad-email', 'Strong-Password-123!', 'Strong-Password-123!')->assertExitCode(1);
        $this->commandWith('mismatch@example.invalid', 'Strong-Password-123!', 'different')->assertExitCode(1);
        $this->commandWith('weak@example.invalid', 'abcdefghijkl', 'abcdefghijkl')->assertExitCode(1);

        self::assertFalse(User::where('email', 'mismatch@example.invalid')->exists());
        self::assertFalse(User::where('email', 'weak@example.invalid')->exists());
    }

    public function test_command_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'existing@example.invalid']);

        $this->commandWith('existing@example.invalid', 'Strong-Password-123!', 'Strong-Password-123!')
            ->assertExitCode(1);

        self::assertSame(1, User::where('email', 'existing@example.invalid')->count());
    }

    public function test_missing_permission_mapping_fails_without_creating_user(): void
    {
        $role = Role::findByName('super_admin', 'web');
        $permission = Permission::findByName('admin.access', 'web');
        DB::table('role_has_permissions')->where('role_id', $role->id)->where('permission_id', $permission->id)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->commandWith('blocked@example.invalid', 'Strong-Password-123!', 'Strong-Password-123!')
            ->expectsOutput('Required administrator role or permission seed data is missing.')
            ->assertExitCode(1);

        self::assertFalse(User::where('email', 'blocked@example.invalid')->exists());
    }

    public function test_missing_super_admin_role_fails_without_creating_user(): void
    {
        $role = Role::findByName('super_admin', 'web');
        DB::table('role_has_permissions')->where('role_id', $role->id)->delete();
        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->commandWith('blocked-role@example.invalid', 'Strong-Password-123!', 'Strong-Password-123!')
            ->expectsOutput('Required administrator role or permission seed data is missing.')
            ->assertExitCode(1);

        self::assertFalse(User::where('email', 'blocked-role@example.invalid')->exists());
    }
}
