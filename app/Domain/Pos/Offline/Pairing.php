<?php

namespace App\Domain\Pos\Offline;

use App\Domain\Pos\PosAccess;
use App\Enums\OfflineAllocationStatus;
use App\Enums\PosSyncOperationStatus;
use App\Models\CashierSession;
use App\Models\PosDevice;
use App\Models\PosSyncOperation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class Pairing
{
    public function bootstrap(User $actor, string $secret): array
    {
        abort_unless(PosAccess::sell($actor), 403);
        $open = $actor->cashierSessions()->open()->firstOrFail();

        return DB::transaction(function () use ($actor, $open, $secret): array {
            $device = self::activeDevice($open->pos_device_id);
            $shift = $actor->cashierSessions()->open()->lockForUpdate()->findOrFail($open->id);
            $key = 'lease.'.$device->id;
            $lease = DeviceState::get($key);
            $digest = hash('sha256', $secret);
            if ($lease) {
                self::verify($lease, $actor, $shift->id, $secret);
            } else {
                $lease = [
                    'actor' => $actor->id, 'shift' => $shift->id, 'digest' => $digest,
                    'issued' => now('UTC')->timestamp, 'expires' => now('UTC')->addHours(24)->timestamp,
                    'start' => $device->last_sync_cursor,
                ];
            }

            self::ensureReviewed($device, $lease['start']);
            $catalog = [];
            foreach ($device->offlineAllocations()->where('status', OfflineAllocationStatus::Active)->limit(250)->get() as $allocation) {
                $snapshot = DeviceState::get('allocation.'.$allocation->id);
                if ($snapshot && $allocation->remaining_quantity > 0) {
                    $catalog[] = ['id' => $allocation->id, 'remaining' => $allocation->remaining_quantity] + $snapshot;
                }
            }

            $lease['allocations'] = array_column($catalog, 'id');
            DeviceState::put($key, $lease);

            return [
                'device' => $device->id, 'shift' => $shift->id, 'actor' => $actor->id,
                'cursor' => $device->last_sync_cursor,
                'expires' => $lease['expires'], 'server_time' => now('UTC')->timestamp, 'catalog' => $catalog,
            ];
        }, 3);
    }

    public static function activeDevice(int $id): PosDevice
    {
        return PosDevice::where('is_active', true)->whereHas('cashRegister', fn ($query) => $query->where('is_active', true))
            ->lockForUpdate()->findOrFail($id);
    }

    public static function verify(?array $lease, User $actor, int $shift, string $secret): void
    {
        abort_unless($lease && $lease['actor'] === $actor->id && $lease['shift'] === $shift
            && hash_equals($lease['digest'], hash('sha256', $secret)), 403, 'Bu brauzer qurilma va smenaga juftlanmagan.');
    }

    public function finish(User $actor, int $deviceId, int $shift, string $secret, int $cursor): void
    {
        abort_unless(PosAccess::sell($actor), 403);
        DB::transaction(function () use ($actor, $deviceId, $shift, $secret, $cursor): void {
            $device = PosDevice::lockForUpdate()->findOrFail($deviceId);
            CashierSession::lockForUpdate()->findOrFail($shift);
            $lease = DeviceState::get('lease.'.$device->id);
            if (! $lease && $device->last_sync_cursor === $cursor) {
                abort_unless(CashierSession::where('cashier_id', $actor->id)->where('pos_device_id', $device->id)->whereKey($shift)->exists(), 403);

                return;
            }
            self::verify($lease, $actor, $shift, $secret);
            if ($device->last_sync_cursor !== $cursor) {
                throw ValidationException::withMessages(['queue' => 'Navbat to‘liq yuborilmagan.']);
            }
            self::ensureReviewed($device, $lease['start']);
            DeviceState::delete('lease.'.$device->id);
        }, 3);
    }

    private static function ensureReviewed(PosDevice $device, int $start): void
    {
        foreach ($device->syncOperations()->where('sequence_number', '>', $start)
            ->where('status', PosSyncOperationStatus::Rejected)->lazyById() as $operation) {
            if (! DeviceState::get('review.'.$operation->id)) {
                throw ValidationException::withMessages(['queue' => 'Rad etilgan savdoni mas’ul xodim tekshirishi kerak.']);
            }
        }
    }

    public function review(User $actor, int $id, string $note): void
    {
        abort_unless(PosAccess::manage($actor), 403);
        DB::transaction(function () use ($actor, $id, $note): void {
            $operation = PosSyncOperation::where('status', PosSyncOperationStatus::Rejected)->findOrFail($id);
            PosDevice::lockForUpdate()->findOrFail($operation->pos_device_id);
            if (! DeviceState::get('review.'.$operation->id)) {
                DeviceState::put('review.'.$operation->id, ['actor' => $actor->id, 'note' => $note, 'at' => now('UTC')->toIso8601String()]);
            }
        }, 3);
    }

    public function abandon(User $actor, int $id, string $note): void
    {
        abort_unless(PosAccess::manage($actor), 403);
        DB::transaction(function () use ($actor, $id, $note): void {
            $device = PosDevice::lockForUpdate()->findOrFail($id);
            $lease = DeviceState::get('lease.'.$id);
            if (! $lease) {
                return;
            }
            CashierSession::lockForUpdate()->findOrFail($lease['shift']);
            DeviceState::put('recovery.'.$id.'.'.Str::uuid(), [
                'actor' => $actor->id, 'shift' => $lease['shift'], 'note' => $note, 'cursor' => $device->last_sync_cursor,
                'at' => now('UTC')->toIso8601String(),
            ]);
            $device->forceFill(['is_active' => false])->save();
            DeviceState::delete('lease.'.$id);
        }, 3);
    }
}
