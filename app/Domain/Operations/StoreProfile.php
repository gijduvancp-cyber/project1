<?php

namespace App\Domain\Operations;

use App\Enums\SettingType;
use App\Models\Setting;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;

final class StoreProfile
{
    public const PAGES = ['about', 'contact', 'delivery', 'returns', 'privacy', 'terms'];

    public const FIELDS = [
        'name' => 'nullable|string|max:60',
        'announcement' => 'nullable|string|max:200',
        'inventory.reservation.cod_minutes' => 'required|integer|between:1,1440',
    ];

    public static function rules(): array
    {
        $rules = ['name' => self::FIELDS['name'], 'announcement' => self::FIELDS['announcement'],
            'cod_minutes' => self::FIELDS['inventory.reservation.cod_minutes']];
        foreach (self::PAGES as $page) {
            $rules[$page.'_title'] = 'nullable|string|max:100|required_with:'.$page.'_body';
            $rules[$page.'_body'] = 'nullable|string|max:2000|required_with:'.$page.'_title';
        }

        return $rules;
    }

    public static function values(): array
    {
        $keys = ['storefront.name', 'storefront.announcement', 'inventory.reservation.cod_minutes', ...array_map(fn ($page) => 'storefront.info.'.$page, self::PAGES)];

        return Setting::whereIn('key', $keys)->pluck('value', 'key')->all();
    }

    public static function write(User $actor, array $values): void
    {
        abort_unless($actor->canAccessPanel(Filament::getPanel('admin')) && $actor->can('users.manage'), 403);
        DB::transaction(function () use ($actor, $values): void {
            $settings = [
                'storefront.name' => [$values['name'] ?? '', SettingType::String],
                'storefront.announcement' => [$values['announcement'] ?? '', SettingType::String],
                'inventory.reservation.cod_minutes' => [(string) $values['cod_minutes'], SettingType::Integer],
            ];
            foreach (self::PAGES as $page) {
                $settings['storefront.info.'.$page] = [json_encode([
                    'title' => $values[$page.'_title'] ?? '',
                    'body' => $values[$page.'_body'] ?? '',
                ], JSON_THROW_ON_ERROR), SettingType::Json];
            }
            foreach ($settings as $key => [$value, $type]) {
                $entry = Setting::where('key', $key)->lockForUpdate()->first() ?? new Setting(['key' => $key]);
                $old = $entry->value;
                if ($old === $value) {
                    continue;
                }
                $entry->fill(['value' => $value, 'type' => $type])->save();
                Audit::record($actor, 'settings.updated', $entry, ['value' => $old], ['key' => $key, 'value' => $value]);
            }
        }, 3);
    }
}
