<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends Model
{
    use HasFactory;

    protected $table = 'brands';

    protected $fillable = ['name', 'slug', 'logo'];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public const INACTIVE_SETTING_PREFIX = 'catalog.brand.inactive.';

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotExists(function ($settings): void {
            $settings->selectRaw('1')->from('settings')
                ->whereRaw('settings.`key` = CONCAT(?, brands.id)', [self::INACTIVE_SETTING_PREFIX]);
        });
    }

    public function inactiveSettingKey(): string
    {
        return self::INACTIVE_SETTING_PREFIX.$this->getKey();
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'brand_id');
    }
}
