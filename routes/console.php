<?php

use App\Domain\Operations\Audit;
use App\Domain\Orders\ReservationExpiry;
use App\Domain\Pos\Offline\Allocations;
use App\Domain\Pos\Offline\DeviceState;
use App\Enums\OfflineAllocationStatus;
use App\Enums\PosSyncOperationStatus;
use App\Models\OfflineAllocation;
use App\Models\PosDevice;
use App\Models\PosSyncOperation;
use App\Models\Setting;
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

Artisan::command('project1:retire-offline {--device= : Device ID to release after reconciliation} {--actor= : Manager email} {--confirm= : Exact RECONCILED-ID phrase} {--note= : Reconciliation reference}', function (): int {
    $deviceId = $this->option('device');
    $active = OfflineAllocation::where('status', OfflineAllocationStatus::Active)->count();
    $leases = Setting::where('key', 'like', 'pos.offline.lease.%')->count();
    $pending = PosSyncOperation::where('status', PosSyncOperationStatus::Pending)->count();
    $this->line("Active allocations: {$active}; device leases: {$leases}; pending sync operations: {$pending}.");

    if (! $deviceId) {
        $this->comment('Read-only report. Inspect each offline browser queue before using --device.');

        return ($active || $leases || $pending) ? 1 : 0;
    }

    if (! ctype_digit((string) $deviceId) || $this->option('confirm') !== 'RECONCILED-'.$deviceId
        || blank($this->option('note')) || blank($this->option('actor'))) {
        $this->error('Device, manager email, note and exact RECONCILED-ID confirmation are required.');

        return 1;
    }

    $actor = User::where('email', $this->option('actor'))->first();
    if (! $actor || ! $actor->is_active || ! $actor->can('finance.manage') || ! $actor->can('admin.access')) {
        $this->error('An active finance manager with admin access is required.');

        return 1;
    }

    try {
        DB::transaction(function () use ($deviceId, $actor): void {
            $device = PosDevice::lockForUpdate()->findOrFail($deviceId);
            if (DeviceState::get('lease.'.$device->id)
                || PosSyncOperation::where('pos_device_id', $device->id)->where('status', PosSyncOperationStatus::Pending)->exists()) {
                throw new DomainException('Active pairing or pending sync operation remains. Reconcile using the previous release first.');
            }
            foreach (PosSyncOperation::where('pos_device_id', $device->id)->where('status', PosSyncOperationStatus::Rejected)->cursor() as $operation) {
                if (! DeviceState::get('review.'.$operation->id)) {
                    throw new DomainException('An unreviewed rejected operation remains.');
                }
            }
            foreach (OfflineAllocation::where('pos_device_id', $device->id)->where('status', OfflineAllocationStatus::Active)->orderBy('product_variant_id')->orderBy('id')->pluck('id') as $id) {
                app(Allocations::class)->release($actor, $id);
            }
            $device->forceFill(['is_active' => false])->save();
            Audit::record($actor, 'offline.retired', $device, after: ['device' => $device->id, 'note' => $this->option('note')]);
        }, 3);
    } catch (Throwable $exception) {
        $this->error($exception->getMessage());

        return 1;
    }

    $this->info('Device retired; unused allocations released. Local browser data was not deleted.');

    return 0;
})->purpose('Audit and explicitly retire a reconciled offline POS device');
