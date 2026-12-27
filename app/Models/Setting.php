<?php

namespace App\Models;

use App\Enums\SettingType;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $table = 'settings';

    protected $fillable = ['key', 'value', 'type'];

    protected function casts(): array
    {
        return [
            'type' => SettingType::class,
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
