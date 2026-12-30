<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StaffAuthenticationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_redirects_guests_and_has_no_registration_route(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();
        $this->get('/admin/register')->assertNotFound();
    }

    public static function panelRoleCases(): array
    {
        return [
            'super_admin' => ['super_admin', true],
            'manager' => ['manager', true],
            'cashier' => ['cashier', true],
            'warehouse_manager' => ['warehouse_manager', true],
            'accountant' => ['accountant', true],
            'customer' => ['customer', false],
        ];
    }

    #[DataProvider('panelRoleCases')]
    public function test_seeded_roles_control_panel_and_http_boundary(string $role, bool $allowed): void
    {
        $user = User::factory()->create(['password' => 'Valid-Staff-Password-123!']);
        $user->assignRole($role);

        self::assertSame($role !== 'cashier' && $allowed, $user->can('admin.access'), $role);
        self::assertSame($allowed, $user->canAccessPanel(Filament::getPanel('admin')), $role);

        $response = $this->actingAs($user, 'web')->get('/admin');
        $allowed ? $response->assertOk() : $response->assertForbidden();
    }

    public function test_seeded_permission_grants_are_exact(): void
    {
        $expected = [
            'manager' => ['admin.access', 'finance.view', 'inventory.manage', 'orders.manage', 'products.manage', 'reports.view', 'returns.manage'],
            'cashier' => ['pos.sell', 'returns.manage'],
            'warehouse_manager' => ['admin.access', 'inventory.manage'],
            'accountant' => ['admin.access', 'finance.manage', 'finance.view', 'reports.view'],
            'customer' => [],
        ];

        foreach ($expected as $role => $permissions) {
            self::assertSame($permissions, Role::findByName($role, 'web')->permissions->pluck('name')->sort()->values()->all(), $role);
        }

        self::assertCount(10, Role::findByName('super_admin', 'web')->permissions);
    }

    public function test_inactive_and_unprivileged_users_are_denied(): void
    {
        $inactive = User::factory()->create(['password' => 'Valid-Staff-Password-123!', 'is_active' => false]);
        $inactive->assignRole('super_admin');
        $this->actingAs($inactive, 'web')->get('/admin')->assertForbidden();

        $unprivileged = User::factory()->create(['password' => 'Valid-Staff-Password-123!']);
        $this->actingAs($unprivileged, 'web')->get('/admin')->assertForbidden();

        $passwordless = User::factory()->create();
        $passwordless->assignRole('super_admin');
        $this->actingAs($passwordless, 'web')->get('/admin')->assertForbidden();
    }

    public function test_passwords_are_hashed_and_hidden(): void
    {
        $user = User::factory()->create(['password' => 'Valid-Staff-Password-123!']);
        $user->setRememberToken('test-remember-token');

        self::assertTrue(Hash::check('Valid-Staff-Password-123!', $user->password));
        self::assertNotSame('Valid-Staff-Password-123!', $user->password);
        self::assertArrayNotHasKey('password', $user->toArray());
        self::assertArrayNotHasKey('remember_token', $user->toArray());
        self::assertStringNotContainsString($user->password, $user->toJson());
        self::assertStringNotContainsString('test-remember-token', $user->toJson());
        self::assertFalse($user->fill(['is_active' => false])->is_active === false);
    }

    public function test_filament_login_uses_email_password_and_generic_failure(): void
    {
        $user = User::factory()->create(['password' => 'Valid-Staff-Password-123!']);
        $user->assignRole('manager');

        Livewire::test(Login::class)
            ->set('data.email', $user->email)
            ->set('data.password', 'wrong-password')
            ->call('authenticate')
            ->assertHasErrors(['data.email']);
        $this->assertGuest('web');

        Livewire::test(Login::class)
            ->set('data.email', $user->email)
            ->set('data.password', 'Valid-Staff-Password-123!')
            ->call('authenticate');
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_filament_login_rate_limits_repeated_failures(): void
    {
        $key = 'livewire-rate-limiter:'.sha1(Login::class.'|authenticate|127.0.0.1');
        RateLimiter::clear($key);

        try {
            for ($attempt = 0; $attempt < 5; $attempt++) {
                Livewire::test(Login::class)
                    ->set('data.email', 'absent@example.invalid')
                    ->set('data.password', 'wrong-password')
                    ->call('authenticate')
                    ->assertHasErrors(['data.email']);
            }

            self::assertTrue(RateLimiter::tooManyAttempts($key, 5));
            Livewire::test(Login::class)
                ->set('data.email', 'absent@example.invalid')
                ->set('data.password', 'wrong-password')
                ->call('authenticate');
            $this->assertGuest('web');
        } finally {
            RateLimiter::clear($key);
        }
    }

    public function test_logout_invalidates_session_and_rotates_csrf_token(): void
    {
        $user = User::factory()->create(['password' => 'Valid-Staff-Password-123!']);
        $user->assignRole('super_admin');
        $this->actingAs($user, 'web')->get('/admin')->assertOk();

        $session = $this->app->make('session.store');
        $oldId = $session->getId();
        $oldToken = $session->token();

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest('web');
        self::assertNotSame($oldId, $session->getId());
        self::assertNotSame($oldToken, $session->token());
    }
}
