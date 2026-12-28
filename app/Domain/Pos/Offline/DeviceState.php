<?php

namespace App\Domain\Pos\Offline;

use App\Enums\SettingType;
use App\Models\Setting;

final class DeviceState
{
    public static function get(string $key): ?array
    {
        $state = Setting::where('key', 'pos.offline.'.$key)->lockForUpdate()->value('value');

        return $state === null ? null : json_decode($state, true, flags: JSON_THROW_ON_ERROR);
    }

    public static function put(string $key, array $value): void
    {
        Setting::updateOrCreate(['key' => 'pos.offline.'.$key], [
            'value' => json_encode($value, JSON_THROW_ON_ERROR), 'type' => SettingType::Json,
        ]);
    }

    public static function delete(string $key): void
    {
        Setting::where('key', 'pos.offline.'.$key)->delete();
    }
}
