<?php

namespace App\Domain\Pos;

use App\Domain\Operations\Drawer;
use App\Domain\Pos\Offline\DeviceState;
use App\Enums\CashierSessionStatus;
use App\Enums\CashMovementType;
use App\Models\CashierSession;
use App\Models\CashRegister;
use App\Models\PosDevice;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Shifts
{
    public const MONEY = '/\A[0-9]{1,16}(?:\.[0-9]{1,2})?\z/';

    public function open(User $cashier, int $deviceId, string $cash): CashierSession
    {
        abort_unless(PosAccess::sell($cashier), 403);

        try {
            return DB::transaction(function () use ($cashier, $deviceId, $cash): CashierSession {
                User::lockForUpdate()->findOrFail($cashier->id);
                $device = PosDevice::where('is_active', true)->lockForUpdate()->findOrFail($deviceId);
                CashRegister::where('is_active', true)->lockForUpdate()->findOrFail($device->cash_register_id);

                $shift = $cashier->cashierSessions()->make()->forceFill([
                    'cash_register_id' => $device->cash_register_id, 'pos_device_id' => $device->id,
                    'opening_cash' => $cash, 'opened_at' => now('UTC'), 'status' => CashierSessionStatus::Open,
                ]);
                $shift->save();

                return $shift;
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            if (! str_contains($e->getMessage(), 'uq_open_')) {
                throw $e;
            }

            throw ValidationException::withMessages(['device' => 'Kassada yoki sizning hisobingizda ochiq smena mavjud.']);
        }
    }

    public function close(User $actor, int $id, string $actual): void
    {
        abort_unless(PosAccess::sell($actor) || PosAccess::manage($actor), 403);
        DB::transaction(function () use ($actor, $id, $actual): void {
            $shift = CashierSession::lockForUpdate()->findOrFail($id);
            abort_unless($shift->cashier_id === $actor->id || PosAccess::manage($actor), 403);
            if ($shift->status === CashierSessionStatus::Closed) {
                return;
            }

            if (DeviceState::get('lease.'.$shift->pos_device_id)) {
                throw ValidationException::withMessages(['shift' => 'Oflayn navbatni solishtiring va qurilmani juftlikdan chiqaring.']);
            }

            $expected = Drawer::expected($shift);

            $shift->forceFill([
                'expected_cash' => (string) $expected, 'closing_cash' => $actual,
                'closed_at' => now('UTC'), 'status' => CashierSessionStatus::Closed,
            ])->save();
        }, 3);
    }

    public function movement(User $actor, int $id, array $data): void
    {
        abort_unless(PosAccess::manage($actor), 403);
        DB::transaction(function () use ($actor, $id, $data): void {
            $shift = CashierSession::open()->lockForUpdate()->findOrFail($id);
            $shift->cashMovements()->make()->forceFill([
                'user_id' => $actor->id, 'type' => CashMovementType::from((int) $data['type']),
                'amount' => $data['amount'], 'reason' => $data['reason'], 'occurred_at' => now('UTC'),
            ])->save();
        }, 3);
    }
}
